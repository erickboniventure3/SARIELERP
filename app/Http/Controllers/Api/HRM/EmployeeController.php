<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\EmployeeRequest;
use App\Models\HRM\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        $employees = Employee::query()
            ->where('organization_id', $this->organizationId($request))
            ->with(['department', 'position', 'dutyStation', 'supervisor'])
            ->when($request->string('status')->isNotEmpty(), fn ($query) => $query->where('employment_status', $request->string('status')))
            ->paginate();

        return response()->json($employees);
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $employee = Employee::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($employee->load(['department', 'position']), 201);
    }

    public function show(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($employee->organization_id === $this->organizationId($request), 404);

        return response()->json($employee->load(['department', 'position', 'dutyStation', 'supervisor', 'employmentDetail', 'contracts']));
    }

    public function update(EmployeeRequest $request, Employee $employee): JsonResponse
    {
        abort_unless($employee->organization_id === $this->organizationId($request), 404);
        $employee->update($request->validated());

        return response()->json($employee->fresh(['department', 'position']));
    }

    public function destroy(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($employee->organization_id === $this->organizationId($request), 404);
        $employee->update(['employment_status' => 'Terminated']);
        $employee->delete();

        return response()->json(null, 204);
    }
}
