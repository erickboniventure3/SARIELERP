<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\ContractRequest;
use App\Models\HRM\Contract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ContractController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(Contract::where('organization_id', $this->organizationId($request))->with('employee')->latest('end_date')->paginate());
    }

    public function store(ContractRequest $request): JsonResponse
    {
        $contract = Contract::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($contract->load('employee'), 201);
    }

    public function update(ContractRequest $request, Contract $contract): JsonResponse
    {
        abort_unless($contract->organization_id === $this->organizationId($request), 404);
        $contract->update($request->validated());

        return response()->json($contract->fresh('employee'));
    }

    public function destroy(Request $request, Contract $contract): Response
    {
        abort_unless($contract->organization_id === $this->organizationId($request), 404);

        if ($contract->signed_contract_path) {
            $disk = Storage::disk('local')->exists($contract->signed_contract_path) ? 'local' : 'public';
            Storage::disk($disk)->delete($contract->signed_contract_path);
        }

        $contract->delete();

        return response()->noContent();
    }
}
