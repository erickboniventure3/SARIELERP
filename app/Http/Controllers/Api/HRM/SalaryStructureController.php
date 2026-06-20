<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\SalaryStructureRequest;
use App\Models\HRM\SalaryStructure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryStructureController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(SalaryStructure::where('organization_id', $this->organizationId($request))->with('employee')->paginate());
    }

    public function store(SalaryStructureRequest $request): JsonResponse
    {
        $salary = SalaryStructure::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($salary, 201);
    }

    public function update(SalaryStructureRequest $request, SalaryStructure $salaryStructure): JsonResponse
    {
        abort_unless($salaryStructure->organization_id === $this->organizationId($request), 404);
        $salaryStructure->update($request->validated());

        return response()->json($salaryStructure);
    }
}
