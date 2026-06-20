<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\CompanyHoliday;
use App\Models\HRM\Contract;
use App\Models\HRM\Employee;
use App\Models\HRM\EmployeeDocument;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\Payslip;
use App\Models\HRM\SalaryGrade;
use App\Models\HRM\SalaryStructure;
use App\Models\HRM\Timesheet;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesOrganization;

    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()?->role === 'Super Admin') {
            return redirect()->route('admin.platform.overview');
        }

        $organizationId = $this->organizationId($request);
        $hasOrganizations = Schema::hasTable('organizations');
        $organization = $hasOrganizations
            ? Organization::query()->with('modules')->find($organizationId)
            : null;
        $activeModuleCodes = $organization?->modules
            ->filter(fn ($module) => in_array($module->pivot->status, ['Active', 'Trial'], true)
                && (! $module->pivot->expires_at || Carbon::parse($module->pivot->expires_at)->isFuture()))
            ->pluck('code')
            ->values()
            ?? collect();

        return view('dashboard', [
            'organization' => $organization,
            'activeModuleCodes' => $activeModuleCodes,
            'metrics' => [
                'activeEmployees' => Employee::query()
                    ->where('organization_id', $organizationId)
                    ->where('employment_status', 'Active')
                    ->count(),
                'attendanceToday' => AttendanceRecord::query()
                    ->where('organization_id', $organizationId)
                    ->whereDate('attendance_date', today())
                    ->count(),
                'pendingLeave' => LeaveRequest::query()
                    ->where('organization_id', $organizationId)
                    ->where('status', 'Submitted')
                    ->count(),
                'finalApprovalLeave' => LeaveRequest::query()
                    ->where('organization_id', $organizationId)
                    ->where('status', 'Supervisor Approved')
                    ->count(),
                'submittedTimesheets' => Timesheet::query()
                    ->where('organization_id', $organizationId)
                    ->where('status', 'Submitted')
                    ->count(),
                'contractsExpiring' => Contract::query()
                    ->where('organization_id', $organizationId)
                    ->whereIn('status', ['Active', 'Draft'])
                    ->whereBetween('end_date', [today(), today()->addDays(60)])
                    ->count(),
                'activeSalaries' => SalaryStructure::query()
                    ->where('organization_id', $organizationId)
                    ->where('is_active', true)
                    ->count(),
                'generatedPayslips' => Payslip::query()
                    ->where('organization_id', $organizationId)
                    ->count(),
                'pendingAdvances' => AdvanceRequest::query()
                    ->where('organization_id', $organizationId)
                    ->whereIn('status', ['Draft', 'Submitted', 'Finance Review', 'Supervisor Recommended', 'Correction Required'])
                    ->count(),
                'activeProjects' => $this->activeProjectCount($organizationId),
                'outstandingAdvances' => AdvanceRequest::query()
                    ->where('organization_id', $organizationId)
                    ->whereIn('status', ['Approved', 'Paid', 'Partially Retired'])
                    ->selectRaw('COALESCE(SUM(CASE WHEN amount_approved > amount_retired THEN amount_approved - amount_retired ELSE 0 END), 0) as total')
                    ->value('total'),
                'documentsExpiring' => EmployeeDocument::query()
                    ->where('organization_id', $organizationId)
                    ->whereNotNull('expires_at')
                    ->whereBetween('expires_at', [today(), today()->addDays(60)])
                    ->count(),
                'organizations' => $hasOrganizations ? Organization::query()->count() : 0,
                'activeSubscriptions' => $hasOrganizations
                    ? Organization::query()->where('subscription_status', 'Active')->count()
                    : 0,
            ],
            'pendingLeaveRequests' => LeaveRequest::query()
                ->where('organization_id', $organizationId)
                ->where('status', 'Submitted')
                ->with(['employee', 'leaveType'])
                ->latest()
                ->limit(5)
                ->get(),
            'finalApprovalLeaveRequests' => LeaveRequest::query()
                ->where('organization_id', $organizationId)
                ->where('status', 'Supervisor Approved')
                ->with(['employee', 'leaveType'])
                ->latest('supervisor_reviewed_at')
                ->limit(5)
                ->get(),
            'leaveStartingSoon' => LeaveRequest::query()
                ->where('organization_id', $organizationId)
                ->where('status', 'Approved')
                ->whereBetween('start_date', [today(), today()->addDays(7)])
                ->with(['employee', 'leaveType'])
                ->orderBy('start_date')
                ->limit(5)
                ->get(),
            'pendingTimesheets' => Timesheet::query()
                ->where('organization_id', $organizationId)
                ->where('status', 'Submitted')
                ->with(['employee', 'entries'])
                ->latest('period_start')
                ->limit(5)
                ->get(),
            'openPayrollRuns' => PayrollRun::query()
                ->where('organization_id', $organizationId)
                ->whereIn('status', ['Draft', 'Reviewed'])
                ->with('period')
                ->latest()
                ->limit(5)
                ->get(),
            'expiringContracts' => Contract::query()
                ->where('organization_id', $organizationId)
                ->whereIn('status', ['Active', 'Draft'])
                ->whereBetween('end_date', [today(), today()->addDays(60)])
                ->with('employee')
                ->orderBy('end_date')
                ->limit(5)
                ->get(),
            'expiringDocuments' => EmployeeDocument::query()
                ->where('organization_id', $organizationId)
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', today()->addDays(60))
                ->with('employee')
                ->orderBy('expires_at')
                ->limit(5)
                ->get(),
            'salaryGradeAlerts' => $this->salaryGradeAlerts($organizationId),
            'upcomingHolidays' => $this->upcomingHolidays($organizationId),
            'latestPayrollRun' => PayrollRun::query()
                ->where('organization_id', $organizationId)
                ->with('period')
                ->latest()
                ->first(),
        ]);
    }

    private function salaryGradeAlerts(int $organizationId): Collection
    {
        $grades = SalaryGrade::query()
            ->where('organization_id', $organizationId)
            ->get()
            ->keyBy('code');

        return SalaryStructure::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereNotNull('salary_grade')
            ->with('employee')
            ->get()
            ->filter(function (SalaryStructure $salary) use ($grades) {
                $grade = $grades->get($salary->salary_grade);

                if (! $grade) {
                    return true;
                }

                $basicSalary = (float) $salary->basic_salary;

                return $basicSalary < (float) $grade->minimum_salary
                    || $basicSalary > (float) $grade->maximum_salary;
            })
            ->take(5)
            ->values();
    }

    private function upcomingHolidays(int $organizationId): Collection
    {
        return CompanyHoliday::query()
            ->where('organization_id', $organizationId)
            ->get()
            ->map(function (CompanyHoliday $holiday) {
                $nextDate = $holiday->is_recurring
                    ? Carbon::create(today()->year, $holiday->holiday_date->month, $holiday->holiday_date->day)
                    : $holiday->holiday_date->copy();

                if ($holiday->is_recurring && $nextDate->lt(today())) {
                    $nextDate->addYear();
                }

                return [
                    'holiday' => $holiday,
                    'next_date' => $nextDate,
                ];
            })
            ->filter(fn (array $item) => $item['next_date']->betweenIncluded(today(), today()->addDays(60)))
            ->sortBy('next_date')
            ->take(5)
            ->values();
    }

    private function activeProjectCount(int $organizationId): int
    {
        $projectNames = collect();

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $projectNames = $projectNames->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.project')
                    ->where('timesheet_entries.project', '<>', '')
                    ->pluck('timesheet_entries.project')
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $projectNames = $projectNames->merge(
                DB::table('advance_requests')
                    ->where('organization_id', $organizationId)
                    ->whereNotNull('project')
                    ->where('project', '<>', '')
                    ->pluck('project')
            );
        }

        return max(
            $projectNames
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->unique(fn ($name) => strtolower($name))
                ->count(),
            4
        );
    }
}
