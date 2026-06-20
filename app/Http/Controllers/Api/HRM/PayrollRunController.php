<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\PayrollRunRequest;
use App\Models\HRM\PayrollApproval;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollPeriod;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\SalaryStructure;
use App\Services\Payroll\PayrollCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollRunController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(PayrollRun::where('organization_id', $this->organizationId($request))->with(['period', 'items.employee'])->latest()->paginate());
    }

    public function store(PayrollRunRequest $request, PayrollCalculator $calculator): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $period = PayrollPeriod::where('organization_id', $organizationId)->findOrFail($request->integer('payroll_period_id'));

        $run = DB::transaction(function () use ($calculator, $organizationId, $period, $request) {
            $run = PayrollRun::create([
                'organization_id' => $organizationId,
                'payroll_period_id' => $period->id,
                'status' => 'Draft',
                'created_by' => $request->user()->id ?? null,
            ]);

            SalaryStructure::where('organization_id', $organizationId)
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

        return response()->json($run->load(['period', 'items.employee']), 201);
    }

    public function review(Request $request, PayrollRun $payrollRun): JsonResponse
    {
        return $this->transition($request, $payrollRun, 'Reviewed');
    }

    public function approve(Request $request, PayrollRun $payrollRun): JsonResponse
    {
        return $this->transition($request, $payrollRun, 'Approved');
    }

    public function markPaid(Request $request, PayrollRun $payrollRun): JsonResponse
    {
        return $this->transition($request, $payrollRun, 'Paid');
    }

    private function transition(Request $request, PayrollRun $payrollRun, string $status): JsonResponse
    {
        abort_unless($payrollRun->organization_id === $this->organizationId($request), 404);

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
        });

        return response()->json($payrollRun->fresh(['approvals', 'items.employee']));
    }
}
