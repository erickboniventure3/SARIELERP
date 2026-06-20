<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Models\HRM\AdvancePolicy;
use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\AdvanceRequestDocument;
use App\Models\HRM\AttendanceCorrectionRequest;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\Contract;
use App\Models\HRM\Employee;
use App\Models\HRM\EmployeeDocument;
use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\Payslip;
use App\Models\HRM\Timesheet;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Services\TenantBranding;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeSelfServicePageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(private readonly TenantBranding $tenantBranding)
    {
    }

    public function __invoke(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $organization = Organization::query()->find($organizationId);
        $employee = $this->employeeFor($request, $organizationId);
        $advanceModuleActive = $this->advanceModuleActive($organizationId);
        $timesheetModuleActive = $this->timesheetModuleActive($organizationId);
        $advancePolicy = AdvancePolicy::forOrganization($organizationId);
        $weekStart = $request->date('week_start')?->startOfWeek()->toDateString()
            ?? now()->startOfWeek()->toDateString();
        $payrollMonth = $request->string('payroll_month')->toString();
        $payrollMonthStart = preg_match('/^\d{4}-\d{2}$/', $payrollMonth)
            ? Carbon::createFromFormat('Y-m', $payrollMonth)->startOfMonth()
            : null;

        return view('self-service.index', [
            'employee' => $employee,
            'branding' => $this->tenantBranding->forOrganization($organization),
            'advanceModuleActive' => $advanceModuleActive,
            'timesheetModuleActive' => $timesheetModuleActive,
            'advancePolicy' => $advancePolicy,
            'weekStart' => $weekStart,
            'weekDays' => $this->weekDays($weekStart),
            'projectOptions' => $this->projectOptions($organizationId),
            'activityOptions' => $this->activityOptions($organizationId),
            'leaveBalances' => $employee
                ? LeaveBalance::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->with('leaveType')
                    ->where('year', now()->year)
                    ->get()
                    ->sortByDesc('remaining_days')
                    ->values()
                : collect(),
            'leaveRequests' => $employee
                ? LeaveRequest::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->with('leaveType')
                    ->latest('start_date')
                    ->limit(8)
                    ->get()
                : collect(),
            'timesheets' => $employee
                ? Timesheet::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->with('entries')
                    ->latest('period_start')
                    ->limit(8)
                    ->get()
                : collect(),
            'payslips' => $employee
                ? Payslip::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->with(['item.run.period'])
                    ->when($payrollMonthStart, fn ($query) => $query->whereHas('item.run.period', function ($query) use ($payrollMonthStart) {
                        $query
                            ->whereDate('period_start', '<=', $payrollMonthStart->copy()->endOfMonth())
                            ->whereDate('period_end', '>=', $payrollMonthStart);
                    }))
                    ->latest('generated_at')
                    ->limit(6)
                    ->get()
                : collect(),
            'selectedPayrollMonth' => $payrollMonthStart?->format('Y-m') ?? '',
            'advances' => $employee && $advanceModuleActive
                ? AdvanceRequest::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->with(['documents', 'items'])
                    ->latest('requested_date')
                    ->limit(8)
                    ->get()
                : collect(),
            'todayAttendance' => $employee
                ? AttendanceRecord::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->whereDate('attendance_date', today())
                    ->first()
                : null,
            'attendanceRecords' => $employee
                ? AttendanceRecord::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->latest('attendance_date')
                    ->limit(8)
                    ->get()
                : collect(),
            'attendanceCorrections' => $employee
                ? AttendanceCorrectionRequest::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->latest()
                    ->limit(6)
                    ->get()
                : collect(),
            'documents' => $employee
                ? EmployeeDocument::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect(),
            'contracts' => $employee
                ? Contract::query()
                    ->where('organization_id', $organizationId)
                    ->where('employee_id', $employee->id)
                    ->latest('end_date')
                    ->limit(4)
                    ->get()
                : collect(),
            'documentTypes' => $this->documentTypes(),
            'hrForms' => $this->hrForms(),
            'metrics' => $employee ? $this->metrics($employee, $organizationId) : [
                'remainingLeave' => 0,
                'pendingLeave' => 0,
                'attendanceThisMonth' => 0,
                'submittedTimesheets' => 0,
                'latestPayslip' => 'None',
                'latestPayslipNet' => '0.00',
                'latestTimesheetStatus' => 'None',
                'pendingRequests' => 0,
                'openAdvances' => 0,
            ],
            'announcements' => $this->announcements($employee),
            'notifications' => $employee ? $this->notifications($employee, $organizationId) : collect(),
        ]);
    }

    public function storeTimesheet(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        $weekStart = Carbon::parse($request->input('week_start'))->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6);

        $validated = $request->validate([
            'week_start' => ['required', 'date'],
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
                            'activity' => $activity,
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

        DB::transaction(function () use ($organizationId, $employee, $weekStart, $weekEnd, $entries): void {
            $timesheet = Timesheet::updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'employee_id' => $employee->id,
                    'period_start' => $weekStart->toDateString(),
                    'period_end' => $weekEnd->toDateString(),
                ],
                [
                    'status' => 'Submitted',
                    'approved_by' => null,
                    'approved_at' => null,
                ]
            );

            $timesheet->entries()->delete();
            $timesheet->entries()->createMany($entries);
        });

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Timesheet submitted successfully.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('profile_photo')) {
            if ($employee->profile_photo_path) {
                Storage::disk('public')->delete($employee->profile_photo_path);
            }

            $validated['profile_photo_path'] = $request->file('profile_photo')
                ->store("profile-photos/{$employee->id}", 'public');
        }

        unset($validated['profile_photo']);

        $employee->update($validated);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
            'force_password_reset' => false,
        ]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Password changed successfully.');
    }

    public function updateTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $request->user()->update([
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Email multi-factor authentication preference updated.');
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        AttendanceRecord::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'employee_id' => $employee->id,
                'attendance_date' => today()->toDateString(),
            ],
            [
                'clock_in' => now()->format('H:i'),
                'status' => 'Present',
                'notes' => $request->filled('gps_location')
                    ? 'GPS: '.$request->string('gps_location')->toString()
                    : null,
            ]
        );

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Clock in recorded successfully.');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        $record = AttendanceRecord::firstOrCreate(
            [
                'organization_id' => $organizationId,
                'employee_id' => $employee->id,
                'attendance_date' => today()->toDateString(),
            ],
            [
                'clock_in' => null,
                'status' => 'Present',
            ]
        );

        $record->update(['clock_out' => now()->format('H:i')]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Clock out recorded successfully.');
    }

    public function storeAttendanceCorrection(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'requested_clock_in' => ['nullable', 'date_format:H:i'],
            'requested_clock_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        AttendanceCorrectionRequest::create($validated + [
            'organization_id' => $organizationId,
            'employee_id' => $employee->id,
            'status' => 'Submitted',
        ]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Attendance correction request submitted.');
    }

    public function storeAdvance(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);
        $policy = AdvancePolicy::forOrganization($organizationId);

        abort_unless($employee, 404);

        $validated = $request->validate([
            'purpose' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in($policy->categories ?? AdvancePolicy::defaultCategories())],
            'project' => array_filter([$policy->require_project ? 'required_without:items' : 'nullable', 'string', 'max:255']),
            'requested_by_signature' => ['nullable', 'string', 'max:255'],
            'amount_requested' => array_filter(['nullable', 'numeric', 'min:1', $policy->maximum_amount ? 'max:'.$policy->maximum_amount : null]),
            'requested_date' => ['required', 'date'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:requested_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.project' => [$policy->require_project ? 'required' : 'nullable', 'string', 'max:255'],
            'items.*.activity' => ['nullable', 'string', 'max:255'],
            'items.*.item_requested' => ['nullable', 'string', 'max:255'],
            'items.*.number_of_days' => ['nullable', 'integer', 'min:1', 'max:366'],
            'items.*.location' => ['nullable', 'string', 'max:255'],
            'items.*.start_date' => ['nullable', 'date'],
            'items.*.end_date' => ['nullable', 'date'],
            'items.*.rate_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $items = $this->advanceItemsFrom($validated['items'] ?? [], $organizationId);

        if ($items === [] && isset($validated['amount_requested'])) {
            $items = [[
                'organization_id' => $organizationId,
                'project' => $validated['project'] ?? null,
                'activity' => null,
                'item_requested' => $validated['purpose'],
                'number_of_days' => null,
                'location' => null,
                'start_date' => null,
                'end_date' => null,
                'rate_amount' => (float) $validated['amount_requested'],
                'quantity' => 1,
                'line_total' => (float) $validated['amount_requested'],
                'notes' => null,
            ]];
        }

        $validated['amount_requested'] = collect($items)->sum('line_total');
        $validated['project'] = ($validated['project'] ?? null) ?: ($items[0]['project'] ?? null);

        abort_if($items === [] || $validated['amount_requested'] <= 0, 422, 'Advance request must include at least one item amount.');
        abort_if($policy->require_project && blank($validated['project']), 422, 'Project is required for advance requests.');
        abort_if($policy->maximum_amount && $validated['amount_requested'] > (float) $policy->maximum_amount, 422, 'Advance request exceeds the maximum allowed amount.');

        $this->ensureEmployeeCanRequestAdvance($employee->id, $organizationId, $policy);

        DB::transaction(function () use ($request, $organizationId, $employee, $validated, $items): void {
            unset($validated['items']);

            $advance = AdvanceRequest::create($validated + [
                'organization_id' => $organizationId,
                'employee_id' => $employee->id,
                'requested_by' => $request->user()->id ?? null,
                'requested_by_signature' => ($validated['requested_by_signature'] ?? null) ?: ($request->user()->name ?? null),
                'requested_signed_at' => now(),
                'request_number' => $this->nextAdvanceRequestNumber($organizationId),
                'amount_approved' => 0,
                'amount_retired' => 0,
                'currency' => 'TZS',
                'status' => 'Submitted',
                'submitted_at' => now(),
            ]);

            $advance->items()->createMany($items);
        });

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Advance request submitted successfully.');
    }

    public function uploadAdvanceDocument(Request $request, AdvanceRequest $advanceRequest): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee && $advanceRequest->organization_id === $organizationId && $advanceRequest->employee_id === $employee->id, 404);
        abort_unless(in_array($advanceRequest->status, ['Paid', 'Partially Retired'], true), 422);

        $validated = $request->validate([
            'document_type' => ['required', Rule::in($this->advanceDocumentTypes())],
            'title' => ['required', 'string', 'max:255'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        $path = $file->store("advance-documents/{$advanceRequest->id}", 'local');

        $advanceRequest->documents()->create([
            'organization_id' => $organizationId,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'uploaded_by' => $request->user()->id ?? null,
        ]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Advance evidence uploaded successfully.');
    }

    public function downloadAdvanceDocument(Request $request, AdvanceRequestDocument $document): StreamedResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);
        $advanceRequest = $document->advanceRequest;

        abort_unless(
            $employee
            && $document->organization_id === $organizationId
            && $advanceRequest
            && $advanceRequest->employee_id === $employee->id,
            404
        );
        abort_unless($this->storedFileExists($document->file_path), 404);

        return Storage::disk($this->storedFileDisk($document->file_path))->download($document->file_path, $document->title);
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee, 404);

        $validated = $request->validate([
            'document_type' => ['required', Rule::in($this->documentTypes())],
            'title' => ['required', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        $path = $file->store("employee-documents/{$employee->id}", 'local');

        EmployeeDocument::create([
            'organization_id' => $organizationId,
            'employee_id' => $employee->id,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'expires_at' => $validated['expires_at'] ?? null,
            'uploaded_by' => $request->user()->id ?? 0,
        ]);

        return redirect()
            ->route('self-service.index')
            ->with('success', 'Document uploaded successfully.');
    }

    public function downloadDocument(Request $request, EmployeeDocument $document): StreamedResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee && $document->organization_id === $organizationId && $document->employee_id === $employee->id, 404);
        abort_unless($this->storedFileExists($document->file_path), 404);

        return Storage::disk($this->storedFileDisk($document->file_path))->download($document->file_path, $document->title);
    }

    public function downloadContract(Request $request, Contract $contract): StreamedResponse
    {
        $organizationId = $this->organizationId($request);
        $employee = $this->employeeFor($request, $organizationId);

        abort_unless($employee && $contract->organization_id === $organizationId && $contract->employee_id === $employee->id, 404);
        abort_unless($contract->signed_contract_path && $this->storedFileExists($contract->signed_contract_path), 404);

        return Storage::disk($this->storedFileDisk($contract->signed_contract_path))->download($contract->signed_contract_path, 'signed-contract-'.$contract->id.'.pdf');
    }

    public function downloadHrForm(string $form): StreamedResponse
    {
        abort_unless(array_key_exists($form, $this->hrForms()), 404);

        $title = $this->hrForms()[$form];

        return response()->streamDownload(function () use ($title): void {
            echo $title.PHP_EOL.PHP_EOL;
            echo 'This demo HR form/policy is available from employee self-service.'.PHP_EOL;
            echo 'Replace this generated placeholder with the organization-approved document when ready.'.PHP_EOL;
        }, str($form)->slug()->append('.txt')->toString(), ['Content-Type' => 'text/plain']);
    }

    private function employeeFor(Request $request, int $organizationId): ?Employee
    {
        if ($request->user()?->email) {
            $employee = Employee::query()
                ->where('organization_id', $organizationId)
                ->where('email', $request->user()->email)
                ->with(['department', 'position', 'supervisor'])
                ->first();

            if ($employee) {
                return $employee;
            }
        }

        return null;
    }

    private function storedFileExists(string $path): bool
    {
        return Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path);
    }

    private function storedFileDisk(string $path): string
    {
        return Storage::disk('local')->exists($path) ? 'local' : 'public';
    }

    private function metrics(Employee $employee, int $organizationId): array
    {
        $remainingLeave = LeaveBalance::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->where('year', now()->year)
            ->get()
            ->sum(fn (LeaveBalance $balance) => max(0, $balance->remaining_days));

        $latestPayslip = Payslip::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->with('item')
            ->latest('generated_at')
            ->first();
        $latestTimesheet = Timesheet::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->latest('period_start')
            ->first();
        $pendingLeave = LeaveRequest::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['Submitted', 'Supervisor Approved'])
            ->count();
        $submittedTimesheets = Timesheet::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->where('status', 'Submitted')
            ->count();
        $openAdvances = AdvanceRequest::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['Submitted', 'Finance Review', 'Supervisor Recommended', 'Approved', 'Paid', 'Partially Retired', 'Correction Required'])
            ->count();

        return [
            'remainingLeave' => number_format((float) $remainingLeave, 1),
            'pendingLeave' => $pendingLeave,
            'attendanceThisMonth' => AttendanceRecord::query()
                ->where('organization_id', $organizationId)
                ->where('employee_id', $employee->id)
                ->whereMonth('attendance_date', now()->month)
                ->whereYear('attendance_date', now()->year)
                ->count(),
            'submittedTimesheets' => $submittedTimesheets,
            'latestPayslip' => $latestPayslip?->generated_at?->format('M Y') ?? 'None',
            'latestPayslipNet' => number_format((float) ($latestPayslip?->item?->net_salary ?? 0), 2),
            'latestTimesheetStatus' => $latestTimesheet
                ? $latestTimesheet->period_start->format('M d').' - '.$latestTimesheet->status
                : 'None',
            'pendingRequests' => $pendingLeave + $submittedTimesheets + $openAdvances,
            'openAdvances' => $openAdvances,
        ];
    }

    private function announcements(?Employee $employee): array
    {
        return [
            'Submit weekly timesheets by Friday close of business.',
            'Review your leave balance before applying for annual leave.',
            $employee?->supervisor
                ? 'Your supervisor is '.$employee->supervisor->full_name.'.'
                : 'Supervisor details will appear here once HR assigns them.',
        ];
    }

    private function notifications(Employee $employee, int $organizationId)
    {
        $leaveNotifications = LeaveRequest::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['Approved', 'Rejected', 'Cancelled'])
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->toBase()
            ->map(fn (LeaveRequest $leaveRequest) => [
                'title' => 'Leave '.$leaveRequest->status,
                'body' => $leaveRequest->leaveType?->name ?? 'Leave request',
                'date' => $leaveRequest->updated_at,
                'icon' => 'fas fa-calendar-check',
                'category' => 'Leave',
                'status' => $leaveRequest->status,
                'badge' => match ($leaveRequest->status) {
                    'Approved' => 'success',
                    'Rejected' => 'danger',
                    'Cancelled' => 'warning',
                    default => 'secondary',
                },
            ]);

        $payslipNotifications = Payslip::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->latest('generated_at')
            ->limit(2)
            ->get()
            ->toBase()
            ->map(fn (Payslip $payslip) => [
                'title' => 'New payslip available',
                'body' => $payslip->payslip_number,
                'date' => $payslip->generated_at,
                'icon' => 'fas fa-receipt',
                'category' => 'Payroll',
                'status' => 'Available',
                'badge' => 'info',
            ]);

        $contractNotifications = Contract::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->whereDate('end_date', '>=', today())
            ->whereDate('end_date', '<=', today()->addDays(60))
            ->latest('end_date')
            ->limit(2)
            ->get()
            ->toBase()
            ->map(fn (Contract $contract) => [
                'title' => 'Contract nearing expiry',
                'body' => $contract->end_date->format('M d, Y'),
                'date' => $contract->end_date,
                'icon' => 'fas fa-file-contract',
                'category' => 'Documents',
                'status' => 'Due soon',
                'badge' => 'warning',
            ]);

        $timesheetNotifications = Timesheet::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['Submitted', 'Approved', 'Rejected'])
            ->latest('updated_at')
            ->limit(2)
            ->get()
            ->toBase()
            ->map(fn (Timesheet $timesheet) => [
                'title' => 'Timesheet '.$timesheet->status,
                'body' => $timesheet->period_start->format('M d').' - '.$timesheet->period_end->format('M d, Y'),
                'date' => $timesheet->updated_at,
                'icon' => 'fas fa-clock',
                'category' => 'Timesheets',
                'status' => $timesheet->status,
                'badge' => match ($timesheet->status) {
                    'Approved' => 'success',
                    'Rejected' => 'danger',
                    'Submitted' => 'info',
                    default => 'secondary',
                },
            ]);

        $announcementNotifications = collect($this->announcements($employee))
            ->take(2)
            ->values()
            ->map(fn (string $announcement, int $index) => [
                'title' => 'HR announcement',
                'body' => $announcement,
                'date' => now()->subMinutes($index),
                'icon' => 'fas fa-bullhorn',
                'category' => 'Announcement',
                'status' => 'New',
                'badge' => 'primary',
            ]);

        return $leaveNotifications
            ->merge($payslipNotifications)
            ->merge($contractNotifications)
            ->merge($timesheetNotifications)
            ->merge($announcementNotifications)
            ->sortByDesc('date')
            ->values();
    }

    private function ensureEmployeeCanRequestAdvance(int $employeeId, int $organizationId, AdvancePolicy $policy): void
    {
        if (! $policy->block_when_overdue) {
            return;
        }

        $hasOverdue = AdvanceRequest::query()
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['Paid', 'Partially Retired'])
            ->whereColumn('amount_approved', '>', 'amount_retired')
            ->whereNotNull('retirement_due_date')
            ->whereDate('retirement_due_date', '<', today())
            ->exists();

        abort_if($hasOverdue, 422, 'You have an overdue unretired advance.');
    }

    private function advanceItemsFrom(array $rows, int $organizationId): array
    {
        return collect($rows)
            ->filter(fn (array $row) => filled($row['item_requested'] ?? null) || filled($row['rate_amount'] ?? null))
            ->map(function (array $row) use ($organizationId): array {
                $days = filled($row['number_of_days'] ?? null) ? (int) $row['number_of_days'] : null;
                $quantity = (int) ($row['quantity'] ?? 1);
                $quantity = max($quantity, 1);
                $rate = (float) ($row['rate_amount'] ?? 0);
                $lineTotal = $rate * ($days ?: $quantity);

                return [
                    'organization_id' => $organizationId,
                    'project' => $row['project'] ?? null,
                    'activity' => $row['activity'] ?? null,
                    'item_requested' => $row['item_requested'] ?? 'Advance item',
                    'number_of_days' => $days,
                    'location' => $row['location'] ?? null,
                    'start_date' => $row['start_date'] ?? null,
                    'end_date' => $row['end_date'] ?? null,
                    'rate_amount' => $rate,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                    'notes' => $row['notes'] ?? null,
                ];
            })
            ->values()
            ->all();
    }

    private function advanceModuleActive(int $organizationId): bool
    {
        $organization = Organization::query()
            ->with(['modules' => fn ($query) => $query->where('code', 'advance_retirement')])
            ->find($organizationId);

        $module = $organization?->modules->first();

        return $module
            && in_array($module->pivot->status, ['Active', 'Trial'], true)
            && (! $module->pivot->expires_at || \Illuminate\Support\Carbon::parse($module->pivot->expires_at)->isFuture());
    }

    private function timesheetModuleActive(int $organizationId): bool
    {
        $organization = Organization::query()
            ->with(['modules' => fn ($query) => $query->where('code', 'timesheet_management')])
            ->find($organizationId);

        $module = $organization?->modules->first();

        return $module
            && in_array($module->pivot->status, ['Active', 'Trial'], true)
            && (! $module->pivot->expires_at || Carbon::parse($module->pivot->expires_at)->isFuture());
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
                    ->pluck('timesheet_entries.project')
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $projects = $projects->merge(
                DB::table('advance_requests')
                    ->where('organization_id', $organizationId)
                    ->whereNotNull('project')
                    ->where('project', '<>', '')
                    ->pluck('project')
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
                    ->get()
                    ->map(fn ($row) => [
                        'project' => $row->project,
                        'name' => $row->activity,
                    ])
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $activities = $activities->merge(
                DB::table('advance_requests')
                    ->where('organization_id', $organizationId)
                    ->whereNotNull('activity')
                    ->where('activity', '<>', '')
                    ->select('project', 'activity')
                    ->distinct()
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

    private function nextAdvanceRequestNumber(int $organizationId): string
    {
        $next = (int) AdvanceRequest::query()
            ->where('organization_id', $organizationId)
            ->lockForUpdate()
            ->count() + 1;

        return 'ADV-'.now()->format('Y').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function advanceDocumentTypes(): array
    {
        return ['Advance Support', 'Receipt', 'Invoice', 'Payment Voucher', 'Payment Proof', 'Refund Receipt', 'Reimbursement Proof', 'Approval Memo', 'Attendance Sheet', 'Activity Report', 'Payment Sheet', 'Photo Evidence', 'Procurement Documents', 'Signed Participant List', 'Retirement Form', 'Other'];
    }

    private function documentTypes(): array
    {
        return [
            'ID / Passport',
            'CV',
            'Certificate',
            'Appointment Letter',
            'Signed Policy',
            'Work Permit',
            'NSSF / Insurance',
            'Other',
        ];
    }

    private function hrForms(): array
    {
        return [
            'hr-policy-handbook' => 'HR Policy Handbook',
            'employee-handbook' => 'Employee Handbook',
            'leave-application-guide' => 'Leave Application Guide',
            'advance-retirement-form' => 'Advance Retirement Form',
            'code-of-conduct' => 'Code of Conduct',
            'training-materials' => 'Training Materials',
        ];
    }
}
