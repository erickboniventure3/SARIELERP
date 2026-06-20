<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\DepartmentRequest;
use App\Models\HRM\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(Department::where('organization_id', $this->organizationId($request))->withCount('employees')->paginate());
    }

    public function store(DepartmentRequest $request): JsonResponse
    {
        $department = Department::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($department, 201);
    }

    public function update(DepartmentRequest $request, Department $department): JsonResponse
    {
        abort_unless($department->organization_id === $this->organizationId($request), 404);
        $department->update($request->validated());

        return response()->json($department);
    }
}
