<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\Contract;
use App\Models\HRM\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrReportController extends Controller
{
    use ResolvesOrganization;

    public function summary(Request $request): JsonResponse
    {
        $organizationId = $this->organizationId($request);

        return response()->json([
            'staff_total' => Employee::where('organization_id', $organizationId)->count(),
            'active_staff' => Employee::where('organization_id', $organizationId)->where('employment_status', 'Active')->count(),
            'contracts_expiring_soon' => Contract::where('organization_id', $organizationId)->whereBetween('end_date', [now(), now()->addDays(60)])->count(),
            'attendance_this_month' => AttendanceRecord::where('organization_id', $organizationId)->whereMonth('attendance_date', now()->month)->count(),
            'staff_by_department' => Employee::where('organization_id', $organizationId)
                ->selectRaw('department_id, count(*) as total')
                ->groupBy('department_id')
                ->get(),
        ]);
    }
}
