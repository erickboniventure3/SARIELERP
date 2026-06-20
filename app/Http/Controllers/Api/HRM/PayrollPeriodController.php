<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\PayrollPeriodRequest;
use App\Models\HRM\PayrollPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollPeriodController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(PayrollPeriod::where('organization_id', $this->organizationId($request))->latest('period_start')->paginate());
    }

    public function store(PayrollPeriodRequest $request): JsonResponse
    {
        $period = PayrollPeriod::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($period, 201);
    }
}
