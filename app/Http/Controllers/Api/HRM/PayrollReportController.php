<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollReportController extends Controller
{
    use ResolvesOrganization;

    public function summary(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);

        return response()->json([
            'monthly_payroll' => PayrollRun::where('organization_id', $organizationId)->latest()->first(),
            'gross_total' => PayrollRun::where('organization_id', $organizationId)->sum('gross_total'),
            'deduction_total' => PayrollRun::where('organization_id', $organizationId)->sum('deduction_total'),
            'net_total' => PayrollRun::where('organization_id', $organizationId)->sum('net_total'),
            'allowance_total' => PayrollAllowance::where('organization_id', $organizationId)->sum('amount'),
            'deduction_breakdown' => PayrollDeduction::where('organization_id', $organizationId)
                ->selectRaw('type, sum(amount) as total')
                ->groupBy('type')
                ->get(),
            'approval_status' => PayrollRun::where('organization_id', $organizationId)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->get(),
        ]);
    }
}
