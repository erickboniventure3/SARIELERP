<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\AttendanceRequest;
use App\Models\HRM\AttendanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(AttendanceRecord::where('organization_id', $this->organizationId($request))->with('employee')->latest('attendance_date')->paginate());
    }

    public function store(AttendanceRequest $request): JsonResponse
    {
        $record = AttendanceRecord::updateOrCreate(
            ['employee_id' => $request->integer('employee_id'), 'attendance_date' => $request->date('attendance_date')],
            $request->validated() + ['organization_id' => $this->organizationId($request)]
        );

        return response()->json($record, 201);
    }
}
