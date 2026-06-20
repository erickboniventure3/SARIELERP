<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\Contract;
use App\Models\HRM\Department;
use App\Models\HRM\Employee;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollRun;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportsPageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $dateFrom = $request->date('date_from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $dateTo = $request->date('date_to')?->toDateString() ?? now()->endOfMonth()->toDateString();

        if (Carbon::parse($dateFrom)->greaterThan(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return view('reports.index', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'staffSummary' => $this->staffSummary($organizationId),
            'staffByDepartment' => $this->staffByDepartment($organizationId),
            'attendanceSummary' => $this->attendanceSummary($organizationId, $dateFrom, $dateTo),
            'leaveSummary' => $this->leaveSummary($organizationId, $dateFrom, $dateTo),
            'payrollSummary' => $this->payrollSummary($organizationId, $dateFrom, $dateTo),
            'payrollRuns' => PayrollRun::query()
                ->where('organization_id', $organizationId)
                ->whereHas('period', fn ($query) => $query
                    ->whereDate('period_start', '>=', $dateFrom)
                    ->whereDate('period_end', '<=', $dateTo))
                ->with('period')
                ->withSum('items as employer_contribution_total', 'total_employer_contributions')
                ->latest()
                ->get(),
            'payrollCostByDepartment' => $this->payrollCostByDepartment($organizationId, $dateFrom, $dateTo),
            'payrollLiabilitiesByRun' => $this->payrollLiabilitiesByRun($organizationId, $dateFrom, $dateTo),
            'deductionBreakdown' => PayrollDeduction::query()
                ->where('organization_id', $organizationId)
                ->selectRaw('type, sum(amount) as total')
                ->groupBy('type')
                ->orderBy('type')
                ->get(),
        ]);
    }

    private function staffSummary(int $organizationId): array
    {
        $statusCounts = Employee::query()
            ->where('organization_id', $organizationId)
            ->selectRaw('employment_status, count(*) as total')
            ->groupBy('employment_status')
            ->pluck('total', 'employment_status');

        return [
            'total' => Employee::where('organization_id', $organizationId)->count(),
            'active' => (int) ($statusCounts['Active'] ?? 0),
            'on_leave' => (int) ($statusCounts['On Leave'] ?? 0),
            'suspended' => (int) ($statusCounts['Suspended'] ?? 0),
            'terminated' => (int) ($statusCounts['Terminated'] ?? 0),
            'contracts_expiring_soon' => Contract::query()
                ->where('organization_id', $organizationId)
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays(60)->toDateString()])
                ->count(),
        ];
    }

    private function staffByDepartment(int $organizationId)
    {
        return Department::query()
            ->where('organization_id', $organizationId)
            ->withCount('employees')
            ->orderBy('name')
            ->get();
    }

    private function attendanceSummary(int $organizationId, string $dateFrom, string $dateTo): array
    {
        $counts = AttendanceRecord::query()
            ->where('organization_id', $organizationId)
            ->whereBetween('attendance_date', [$dateFrom, $dateTo])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(['Present', 'Absent', 'Late', 'On Leave', 'Field Work'])
            ->mapWithKeys(fn (string $status) => [$status => (int) ($counts[$status] ?? 0)])
            ->all();
    }

    private function leaveSummary(int $organizationId, string $dateFrom, string $dateTo): array
    {
        $counts = LeaveRequest::query()
            ->where('organization_id', $organizationId)
            ->whereDate('start_date', '<=', $dateTo)
            ->whereDate('end_date', '>=', $dateFrom)
            ->selectRaw('status, count(*) as total, sum(days_requested) as days')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return collect(['Draft', 'Submitted', 'Approved', 'Rejected'])
            ->mapWithKeys(fn (string $status) => [
                $status => [
                    'total' => (int) ($counts[$status]->total ?? 0),
                    'days' => (float) ($counts[$status]->days ?? 0),
                ],
            ])
            ->all();
    }

    private function payrollSummary(int $organizationId, string $dateFrom, string $dateTo): array
    {
        $runs = PayrollRun::query()
            ->where('organization_id', $organizationId)
            ->whereHas('period', fn ($query) => $query
                ->whereDate('period_start', '>=', $dateFrom)
                ->whereDate('period_end', '<=', $dateTo));

        $statusCounts = (clone $runs)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'runs' => (clone $runs)->count(),
            'gross_total' => (clone $runs)->sum('gross_total'),
            'deduction_total' => (clone $runs)->sum('deduction_total'),
            'net_total' => (clone $runs)->sum('net_total'),
            'employer_contribution_total' => $this->payrollItemsInRange($organizationId, $dateFrom, $dateTo)
                ->sum('payroll_items.total_employer_contributions'),
            'status_counts' => collect(['Draft', 'Reviewed', 'Approved', 'Paid'])
                ->mapWithKeys(fn (string $status) => [$status => (int) ($statusCounts[$status] ?? 0)])
                ->all(),
        ];
    }

    private function payrollCostByDepartment(int $organizationId, string $dateFrom, string $dateTo)
    {
        return $this->payrollItemsInRange($organizationId, $dateFrom, $dateTo)
            ->leftJoin('employees', 'payroll_items.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->selectRaw('coalesce(departments.name, "Unassigned") as department_name')
            ->selectRaw('count(distinct payroll_items.employee_id) as employees')
            ->selectRaw('sum(payroll_items.basic_salary) as basic_total')
            ->selectRaw('sum(payroll_items.total_allowances) as allowance_total')
            ->selectRaw('sum(payroll_items.total_deductions) as deduction_total')
            ->selectRaw('sum(payroll_items.total_employer_contributions) as employer_contribution_total')
            ->selectRaw('sum(payroll_items.gross_salary) as gross_total')
            ->selectRaw('sum(payroll_items.net_salary) as net_total')
            ->groupBy(DB::raw('coalesce(departments.name, "Unassigned")'))
            ->orderBy('department_name')
            ->get()
            ->map(function ($row) {
                $row->payroll_cost_total = (float) $row->gross_total + (float) $row->employer_contribution_total;

                return $row;
            });
    }

    private function payrollLiabilitiesByRun(int $organizationId, string $dateFrom, string $dateTo)
    {
        return PayrollRun::query()
            ->where('organization_id', $organizationId)
            ->whereHas('period', fn ($query) => $query
                ->whereDate('period_start', '>=', $dateFrom)
                ->whereDate('period_end', '<=', $dateTo))
            ->with('period')
            ->withSum('items as statutory_deduction_total', 'total_deductions')
            ->withSum('items as employer_contribution_total', 'total_employer_contributions')
            ->latest()
            ->get()
            ->map(function (PayrollRun $run) {
                $run->liability_total = (float) $run->statutory_deduction_total + (float) $run->employer_contribution_total;

                return $run;
            });
    }

    private function payrollItemsInRange(int $organizationId, string $dateFrom, string $dateTo)
    {
        return PayrollItem::query()
            ->where('payroll_items.organization_id', $organizationId)
            ->join('payroll_runs', 'payroll_items.payroll_run_id', '=', 'payroll_runs.id')
            ->join('payroll_periods', 'payroll_runs.payroll_period_id', '=', 'payroll_periods.id')
            ->whereDate('payroll_periods.period_start', '>=', $dateFrom)
            ->whereDate('payroll_periods.period_end', '<=', $dateTo);
    }
}
