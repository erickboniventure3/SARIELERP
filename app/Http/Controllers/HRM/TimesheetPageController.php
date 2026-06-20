<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Employee;
use App\Models\HRM\Timesheet;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Services\TenantBranding;
use App\Services\WorkflowEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TimesheetPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(
        private readonly WorkflowEmailService $workflowEmail,
        private readonly TenantBranding $tenantBranding
    )
    {
    }

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $user = $request->user();
        $canManageTimesheets = $user?->can('hrm.timesheets.manage') ?? false;
        $status = $request->string('status')->toString();
        $employeeId = $request->integer('employee_id');
        $weekStart = $request->date('week_start')?->startOfWeek()->toDateString()
            ?? now()->startOfWeek()->toDateString();
        $dateFrom = $request->date('date_from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date('date_to')?->toDateString() ?? now()->endOfMonth()->toDateString();
        $project = $request->string('project')->toString();

        if (Carbon::parse($dateFrom)->greaterThan(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $availableEmployees = $this->availableEmployees($request, $organizationId);

        if (! $canManageTimesheets) {
            $employeeId = (int) ($availableEmployees->first()?->id ?? 0);
        }

        $timesheets = Timesheet::query()
            ->forOrganization($organizationId)
            ->with(['employee.department', 'employee.position', 'entries'])
            ->whereIn('employee_id', $availableEmployees->pluck('id'))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->latest('period_start')
            ->paginate(10)
            ->withQueryString();

        return view('hrm.timesheets.index', [
            'timesheets' => $timesheets,
            'employees' => $availableEmployees,
            'statuses' => $this->statuses(),
            'selectedStatus' => $status,
            'selectedEmployeeId' => $employeeId,
            'weekStart' => $weekStart,
            'weekDays' => $this->weekDays($weekStart),
            'defaultRows' => range(0, 2),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedProject' => $project,
            'projects' => $this->projectOptions($organizationId),
            'activityOptions' => $this->activityOptions($organizationId),
            'projectSummary' => $this->projectSummary($organizationId, $dateFrom, $dateTo, $project),
            'activitySummary' => $this->activitySummary($organizationId, $dateFrom, $dateTo, $project),
            'effortRows' => $this->effortReportRows($organizationId, $dateFrom, $dateTo, $project)
                ->limit(25)
                ->get(),
            'canManageTimesheets' => $canManageTimesheets,
            'timesheetActions' => $timesheets->getCollection()
                ->mapWithKeys(fn (Timesheet $timesheet) => [$timesheet->id => [
                    'canApprove' => $this->canApproveTimesheet($request, $timesheet),
                    'canReject' => $this->canRejectTimesheet($request, $timesheet),
                ]]),
            'summary' => [
                'total' => Timesheet::forOrganization($organizationId)->count(),
                'submitted' => Timesheet::forOrganization($organizationId)->where('status', 'Submitted')->count(),
                'approved' => Timesheet::forOrganization($organizationId)->where('status', 'Approved')->count(),
                'hours' => DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->sum('timesheet_entries.hours_worked'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $organizationId = $this->organizationId($request);
        $dateFrom = $request->date('date_from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date('date_to')?->toDateString() ?? now()->endOfMonth()->toDateString();
        $project = $request->string('project')->toString();

        if (Carbon::parse($dateFrom)->greaterThan(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $filename = sprintf('timesheet-effort-%s-to-%s.csv', $dateFrom, $dateTo);

        $organization = Organization::query()->find($organizationId);

        return response()->streamDownload(function () use ($organization, $organizationId, $dateFrom, $dateTo, $project): void {
            $handle = fopen('php://output', 'w');
            foreach ($this->tenantBranding->textLines($organization) as $line) {
                fputcsv($handle, [$line]);
            }
            fputcsv($handle, ['Timesheet Effort Report']);
            fputcsv($handle, ['Period', $dateFrom.' to '.$dateTo]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date', 'Employee Code', 'Employee', 'Department', 'Project Charged', 'Activity Charged', 'Status', 'Hours']);

            $this->effortReportRows($organizationId, $dateFrom, $dateTo, $project)
                ->chunk(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->work_date,
                            $row->employee_code,
                            $row->employee_name,
                            $row->department_name,
                            $row->project_name,
                            $row->activity,
                            $row->status,
                            number_format((float) $row->hours_worked, 2, '.', ''),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $canManageTimesheets = $request->user()?->can('hrm.timesheets.manage') ?? false;
        $availableEmployeeIds = $this->availableEmployees($request, $organizationId)->pluck('id')->all();
        $weekStart = Carbon::parse($request->input('week_start'))->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6);

        $validated = $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
                Rule::in($availableEmployeeIds),
            ],
            'week_start' => ['required', 'date'],
            'status' => ['required', Rule::in(['Draft', 'Submitted'])],
            'entries' => ['array'],
            'entries.*.project' => ['nullable', 'string', 'max:255'],
            'entries.*.activity' => ['nullable', 'string', 'max:255'],
            'entries.*.hours' => ['array'],
            'entries.*.hours.*' => ['nullable', 'numeric', 'min:0', 'max:24'],
        ]);

        $missingChargeDetails = collect($validated['entries'] ?? [])
            ->contains(function (array $entry) {
                $rowHours = collect($entry['hours'] ?? [])->sum(fn ($hours) => (float) ($hours ?? 0));

                return $rowHours > 0
                    && (blank($entry['project'] ?? null) || blank($entry['activity'] ?? null));
            });

        if ($missingChargeDetails) {
            return back()
                ->withInput()
                ->withErrors(['entries' => 'Each timesheet row with hours must include both project and activity charged.']);
        }

        $entries = collect($validated['entries'] ?? [])
            ->flatMap(function (array $entry) use ($weekStart) {
                $project = $entry['project'] ?? null;
                $activity = $entry['activity'] ?? null;

                return collect($entry['hours'] ?? [])
                    ->map(function ($hours, $dayOffset) use ($weekStart, $project, $activity) {
                        return [
                            'work_date' => $weekStart->copy()->addDays((int) $dayOffset)->toDateString(),
                            'project' => $project,
                            'activity' => $activity ?: 'General work',
                            'hours_worked' => (float) ($hours ?? 0),
                        ];
                    });
            })
            ->filter(fn (array $entry) => $entry['hours_worked'] > 0)
            ->values()
            ->all();

        if ($entries === []) {
            return back()
                ->withInput()
                ->withErrors(['entries' => 'Enter at least one timesheet entry with hours.']);
        }

        $dailyTotals = collect($entries)
            ->groupBy('work_date')
            ->map(fn ($dayEntries) => $dayEntries->sum('hours_worked'));

        if ($dailyTotals->contains(fn ($hours) => $hours > 24)) {
            return back()
                ->withInput()
                ->withErrors(['entries' => 'Total hours for a single day cannot exceed 24 across all project/activity rows.']);
        }

        $timesheet = DB::transaction(function () use ($organizationId, $validated, $weekStart, $weekEnd, $entries) {
            $timesheet = Timesheet::updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'employee_id' => (int) $validated['employee_id'],
                    'period_start' => $weekStart->toDateString(),
                    'period_end' => $weekEnd->toDateString(),
                ],
                [
                    'status' => $validated['status'],
                    'approved_by' => null,
                    'approved_at' => null,
                ]
            );

            $timesheet->entries()->delete();
            $timesheet->entries()->createMany($entries);

            return $timesheet;
        });

        if ($timesheet->status === 'Submitted') {
            $this->workflowEmail->timesheetSubmitted($timesheet);
        }

        return redirect()
            ->route('hrm.timesheets.index', ['employee_id' => $timesheet->employee_id, 'week_start' => $weekStart->toDateString()])
            ->with('success', $canManageTimesheets ? 'Weekly timesheet saved successfully.' : 'Your timesheet was submitted successfully.');
    }

    public function approve(Request $request, Timesheet $timesheet): RedirectResponse
    {
        abort_unless($timesheet->organization_id === $this->organizationId($request), 404);
        abort_unless($this->canApproveTimesheet($request, $timesheet), 403);
        abort_unless($timesheet->status === 'Submitted', 422);

        $validated = $request->validate([
            'review_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $timesheet->update([
            'status' => 'Approved',
            'approved_by' => $request->user()->id ?? null,
            'approved_at' => now(),
            'review_comment' => $validated['review_comment'] ?? null,
        ]);

        $this->workflowEmail->timesheetStatusChanged($timesheet, 'Approved', $validated['review_comment'] ?? null);

        return redirect()
            ->route('hrm.timesheets.index')
            ->with('success', 'Timesheet approved.');
    }

    public function reject(Request $request, Timesheet $timesheet): RedirectResponse
    {
        abort_unless($timesheet->organization_id === $this->organizationId($request), 404);
        abort_unless($this->canRejectTimesheet($request, $timesheet), 403);
        abort_unless(in_array($timesheet->status, ['Draft', 'Submitted'], true), 422);

        $validated = $request->validate([
            'review_comment' => ['required', 'string', 'max:1000'],
        ]);

        $timesheet->update([
            'status' => 'Rejected',
            'approved_by' => null,
            'approved_at' => null,
            'review_comment' => $validated['review_comment'],
        ]);

        $this->workflowEmail->timesheetStatusChanged($timesheet, 'Rejected', $validated['review_comment']);

        return redirect()
            ->route('hrm.timesheets.index')
            ->with('success', 'Timesheet rejected.');
    }

    private function statuses(): array
    {
        return ['Draft', 'Submitted', 'Approved', 'Rejected'];
    }

    private function weekDays(string $weekStart): array
    {
        $start = Carbon::parse($weekStart)->startOfWeek();

        return collect(range(0, 6))
            ->map(fn (int $day) => $start->copy()->addDays($day))
            ->all();
    }

    private function projectOptions(int $organizationId)
    {
        $projects = collect();

        if (Schema::hasTable('projects')) {
            $projects = $projects->merge(
                Project::query()
                    ->forOrganization($organizationId)
                    ->orderBy('name')
                    ->pluck('name')
            );
        }

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $projects = $projects->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.project')
                    ->where('timesheet_entries.project', '<>', '')
                    ->select('timesheet_entries.project')
                    ->distinct()
                    ->orderBy('timesheet_entries.project')
                    ->pluck('timesheet_entries.project')
            );
        }

        return $projects
            ->map(fn ($project) => trim((string) $project))
            ->filter()
            ->unique(fn ($project) => strtolower($project))
            ->sort()
            ->values();
    }

    private function activityOptions(int $organizationId)
    {
        $activities = collect();

        if (Schema::hasTable('project_activities')) {
            $activities = $activities->merge(
                ProjectActivity::query()
                    ->forOrganization($organizationId)
                    ->with('project')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (ProjectActivity $activity) => [
                        'project' => $activity->project?->name,
                        'name' => $activity->name,
                    ])
            );
        }

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $activities = $activities->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.activity')
                    ->where('timesheet_entries.activity', '<>', '')
                    ->select('timesheet_entries.project', 'timesheet_entries.activity')
                    ->distinct()
                    ->orderBy('timesheet_entries.activity')
                    ->get()
                    ->map(fn ($row) => [
                        'project' => $row->project,
                        'name' => $row->activity,
                    ])
            );
        }

        return $activities
            ->filter(fn (array $activity) => filled($activity['name'] ?? null))
            ->unique(fn (array $activity) => strtolower(($activity['project'] ?? '').'|'.$activity['name']))
            ->sortBy('name')
            ->values();
    }

    private function projectSummary(int $organizationId, string $dateFrom, string $dateTo, string $project)
    {
        return $this->effortBaseQuery($organizationId, $dateFrom, $dateTo, $project)
            ->selectRaw('coalesce(timesheet_entries.project, "Unassigned") as project_name')
            ->selectRaw('sum(timesheet_entries.hours_worked) as hours')
            ->selectRaw('count(distinct timesheets.employee_id) as employees')
            ->groupBy('project_name')
            ->orderByDesc('hours')
            ->limit(8)
            ->get();
    }

    private function activitySummary(int $organizationId, string $dateFrom, string $dateTo, string $project)
    {
        return $this->effortBaseQuery($organizationId, $dateFrom, $dateTo, $project)
            ->selectRaw('coalesce(timesheet_entries.project, "Unassigned") as project_name')
            ->selectRaw('timesheet_entries.activity')
            ->selectRaw('sum(timesheet_entries.hours_worked) as hours')
            ->groupBy('project_name', 'timesheet_entries.activity')
            ->orderByDesc('hours')
            ->limit(10)
            ->get();
    }

    private function effortReportRows(int $organizationId, string $dateFrom, string $dateTo, string $project)
    {
        return $this->effortBaseQuery($organizationId, $dateFrom, $dateTo, $project)
            ->select([
                'timesheet_entries.work_date',
                'employees.employee_code',
                'employees.full_name as employee_name',
                DB::raw('coalesce(departments.name, "Unassigned") as department_name'),
                DB::raw('coalesce(timesheet_entries.project, "Unassigned") as project_name'),
                'timesheet_entries.activity',
                'timesheets.status',
                'timesheet_entries.hours_worked',
            ])
            ->orderBy('timesheet_entries.work_date')
            ->orderBy('employees.full_name')
            ->orderBy('project_name')
            ->orderBy('timesheet_entries.activity');
    }

    private function effortBaseQuery(int $organizationId, string $dateFrom, string $dateTo, string $project)
    {
        return DB::table('timesheet_entries')
            ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
            ->join('employees', 'timesheets.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->where('timesheets.organization_id', $organizationId)
            ->whereBetween('timesheet_entries.work_date', [$dateFrom, $dateTo])
            ->when($project !== '', fn ($query) => $query->where('timesheet_entries.project', $project));
    }

    private function availableEmployees(Request $request, int $organizationId)
    {
        $query = Employee::query()
            ->forOrganization($organizationId)
            ->whereIn('employment_status', ['Active', 'On Leave']);

        $user = $request->user();

        if ($user?->role === 'Supervisor') {
            $supervisorEmployee = $this->employeeForUser($request, $organizationId);

            $query->where(function ($query) use ($supervisorEmployee) {
                $query->whereKey($supervisorEmployee?->id ?: 0)
                    ->orWhere('supervisor_id', $supervisorEmployee?->id ?: 0);
            });
        } elseif (! ($user?->can('hrm.timesheets.manage') ?? false)) {
            $query->whereKey($this->employeeForUser($request, $organizationId)?->id ?: 0);
        }

        return $query
            ->orderBy('full_name')
            ->get(['id', 'employee_code', 'full_name', 'email', 'supervisor_id']);
    }

    private function canApproveTimesheet(Request $request, Timesheet $timesheet): bool
    {
        $user = $request->user();

        if (! ($user?->can('hrm.timesheets.manage') ?? false)) {
            return false;
        }

        if ($user?->role === 'Supervisor') {
            $supervisorEmployee = $this->employeeForUser($request, $timesheet->organization_id);
            $timesheet->loadMissing('employee');

            return $supervisorEmployee
                && (int) $timesheet->employee?->supervisor_id === $supervisorEmployee->id;
        }

        return true;
    }

    private function canRejectTimesheet(Request $request, Timesheet $timesheet): bool
    {
        return $this->canApproveTimesheet($request, $timesheet);
    }

    private function employeeForUser(Request $request, int $organizationId): ?Employee
    {
        $email = $request->user()?->email;

        if (! $email) {
            return null;
        }

        return Employee::query()
            ->where('organization_id', $organizationId)
            ->where('email', $email)
            ->first();
    }
}
