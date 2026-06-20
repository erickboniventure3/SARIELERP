<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\PayrollPeriodRequest;
use App\Http\Requests\HRM\PayrollRunRequest;
use App\Models\HRM\PayrollApproval;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollPeriod;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\SalaryStructure;
use App\Services\Payroll\PayrollCalculator;
use App\Services\WorkflowEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayrollRunPageController extends Controller
{
    use ResolvesOrganization;

    public function __construct(private readonly WorkflowEmailService $workflowEmail)
    {
    }

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);

        $runs = PayrollRun::query()
            ->forOrganization($organizationId)
            ->with(['period', 'items.employee'])
            ->withCount('items')
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $selectedRun = $request->integer('run_id') > 0
            ? PayrollRun::query()
                ->forOrganization($organizationId)
                ->with(['period', 'items.employee.department', 'items.employee.position', 'approvals.approver'])
                ->find($request->integer('run_id'))
            : $runs->first()?->load(['period', 'items.employee.department', 'items.employee.position', 'approvals.approver']);

        $periods = PayrollPeriod::query()
            ->where('organization_id', $organizationId)
            ->latest('period_start')
            ->get();
        $activeSalaryCount = SalaryStructure::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->count();
        $payrollChecks = $selectedRun ? $this->payrollChecks($selectedRun, $activeSalaryCount) : [];

        return view('payroll.runs.index', [
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'periods' => $periods,
            'activeSalaryCount' => $activeSalaryCount,
            'payrollChecks' => $payrollChecks,
            'payrollChecksPassed' => $selectedRun ? $this->payrollChecksPassed($payrollChecks) : false,
            'summary' => [
                'gross_total' => PayrollRun::forOrganization($organizationId)->sum('gross_total'),
                'deduction_total' => PayrollRun::forOrganization($organizationId)->sum('deduction_total'),
                'net_total' => PayrollRun::forOrganization($organizationId)->sum('net_total'),
                'run_count' => PayrollRun::forOrganization($organizationId)->count(),
            ],
        ]);
    }

    public function storePeriod(PayrollPeriodRequest $request): RedirectResponse
    {
        PayrollPeriod::create($request->validated() + [
            'organization_id' => $this->organizationId($request),
        ]);

        return redirect()
            ->route('payroll.runs.index')
            ->with('success', 'Payroll period created successfully.');
    }

    public function store(PayrollRunRequest $request, PayrollCalculator $calculator): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $period = PayrollPeriod::query()
            ->where('organization_id', $organizationId)
            ->findOrFail($request->integer('payroll_period_id'));

        $run = DB::transaction(function () use ($calculator, $organizationId, $period, $request) {
            $run = PayrollRun::create([
                'organization_id' => $organizationId,
                'payroll_period_id' => $period->id,
                'status' => 'Draft',
                'created_by' => $request->user()->id ?? null,
            ]);

            SalaryStructure::query()
                ->where('organization_id', $organizationId)
                ->where('is_active', true)
                ->with('employee')
                ->get()
                ->each(function (SalaryStructure $salary) use ($calculator, $run, $organizationId) {
                    PayrollItem::create($calculator->calculate($salary) + [
                        'organization_id' => $organizationId,
                        'payroll_run_id' => $run->id,
                        'employee_id' => $salary->employee_id,
                    ]);
                });

            $run->update([
                'gross_total' => $run->items()->sum('gross_salary'),
                'deduction_total' => $run->items()->sum('total_deductions'),
                'net_total' => $run->items()->sum('net_salary'),
            ]);

            return $run;
        });

        return redirect()
            ->route('payroll.runs.index', ['run_id' => $run->id])
            ->with('success', 'Payroll run generated successfully.');
    }

    public function review(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        abort_unless($payrollRun->status === 'Draft', 422);

        return $this->transition($request, $payrollRun, 'Reviewed');
    }

    public function approve(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        abort_unless($payrollRun->status === 'Reviewed', 422);

        return $this->transition($request, $payrollRun, 'Approved');
    }

    public function markPaid(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        abort_unless($payrollRun->status === 'Approved', 422);

        return $this->transition($request, $payrollRun, 'Paid');
    }

    private function transition(Request $request, PayrollRun $payrollRun, string $status): RedirectResponse
    {
        abort_unless($payrollRun->organization_id === $this->organizationId($request), 404);
        $request->validate(['comments' => ['nullable', 'string', 'max:2000']]);

        if ($status === 'Reviewed') {
            $activeSalaryCount = SalaryStructure::query()
                ->where('organization_id', $payrollRun->organization_id)
                ->where('is_active', true)
                ->count();

            abort_unless($this->payrollChecksPassed($this->payrollChecks($payrollRun->load('items'), $activeSalaryCount)), 422);
        }

        DB::transaction(function () use ($request, $payrollRun, $status) {
            $payrollRun->update(['status' => $status]);

            if (in_array($status, ['Reviewed', 'Approved'], true)) {
                PayrollApproval::create([
                    'organization_id' => $payrollRun->organization_id,
                    'payroll_run_id' => $payrollRun->id,
                    'approver_id' => $request->user()->id ?? 0,
                    'status' => $status,
                    'comments' => $request->input('comments'),
                    'approved_at' => now(),
                ]);
            }

            DB::afterCommit(fn () => $this->workflowEmail->payrollStatusChanged($payrollRun, $status, $request->input('comments')));
        });

        return redirect()
            ->route('payroll.runs.index', ['run_id' => $payrollRun->id])
            ->with('success', "Payroll run marked {$status}.");
    }

    private function payrollChecks(PayrollRun $run, int $activeSalaryCount): array
    {
        $items = $run->items;
        $gross = (float) $items->sum('gross_salary');
        $deductions = (float) $items->sum('total_deductions');
        $net = (float) $items->sum('net_salary');

        return [
            [
                'label' => 'Payroll items generated',
                'detail' => $items->count().' payroll items',
                'passed' => $items->count() > 0,
                'blocking' => true,
            ],
            [
                'label' => 'Active salaries included',
                'detail' => $items->count().' items for '.$activeSalaryCount.' active salaries',
                'passed' => $activeSalaryCount === 0 || $items->count() === $activeSalaryCount,
                'blocking' => false,
            ],
            [
                'label' => 'Totals reconcile',
                'detail' => 'Gross, deductions, and net match item totals',
                'passed' => abs($gross - (float) $run->gross_total) < 0.01
                    && abs($deductions - (float) $run->deduction_total) < 0.01
                    && abs($net - (float) $run->net_total) < 0.01,
                'blocking' => true,
            ],
            [
                'label' => 'Net payroll is positive',
                'detail' => number_format((float) $run->net_total, 2).' net total',
                'passed' => (float) $run->net_total > 0,
                'blocking' => true,
            ],
        ];
    }

    private function payrollChecksPassed(array $checks): bool
    {
        return collect($checks)
            ->filter(fn (array $check) => $check['blocking'])
            ->every(fn (array $check) => $check['passed']);
    }
}
