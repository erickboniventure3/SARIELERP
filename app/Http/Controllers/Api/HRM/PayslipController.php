<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Employee;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\Payslip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayslipController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);
        $canViewPayroll = $request->user()?->can('payroll.view') ?? false;
        $employeeId = $canViewPayroll ? null : $this->employeeIdForUser($request, $organizationId);

        return response()->json(
            Payslip::query()
                ->where('organization_id', $organizationId)
                ->when(! $canViewPayroll, fn ($query) => $query->where('employee_id', $employeeId ?: 0))
                ->with(['employee', 'item.run.period'])
                ->paginate()
        );
    }

    public function generate(Request $request, PayrollItem $payrollItem): JsonResponse
    {
        abort_unless($payrollItem->organization_id === $this->organizationId($request), 404);

        $payslip = Payslip::firstOrCreate(
            ['payroll_item_id' => $payrollItem->id],
            [
                'organization_id' => $payrollItem->organization_id,
                'employee_id' => $payrollItem->employee_id,
                'payslip_number' => sprintf('PS-%s-%06d', now()->format('Ym'), $payrollItem->id),
                'generated_at' => now(),
            ]
        );

        return response()->json($payslip->load(['employee', 'item']));
    }

    private function employeeIdForUser(Request $request, int $organizationId): ?int
    {
        $email = $request->user()?->email;

        if (! $email) {
            return null;
        }

        return Employee::query()
            ->where('organization_id', $organizationId)
            ->where('email', $email)
            ->value('id');
    }
}
