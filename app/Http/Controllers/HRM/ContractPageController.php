<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\ContractRequest;
use App\Models\HRM\Contract;
use App\Models\HRM\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ContractPageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $status = $request->string('status')->toString();
        $employeeId = $request->integer('employee_id');

        $contracts = Contract::query()
            ->forOrganization($organizationId)
            ->with(['employee.department', 'employee.position'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($employeeId > 0, fn ($query) => $query->where('employee_id', $employeeId))
            ->latest('end_date')
            ->paginate(10)
            ->withQueryString();

        return view('hrm.contracts.index', [
            'contracts' => $contracts,
            'employees' => Employee::query()
                ->forOrganization($organizationId)
                ->orderBy('full_name')
                ->get(['id', 'employee_code', 'full_name']),
            'statuses' => $this->statuses(),
            'selectedStatus' => $status,
            'selectedEmployeeId' => $employeeId,
            'summary' => [
                'total' => Contract::forOrganization($organizationId)->count(),
                'active' => Contract::forOrganization($organizationId)->where('status', 'Active')->count(),
                'expiring_soon' => Contract::query()
                    ->forOrganization($organizationId)
                    ->whereIn('status', ['Active', 'Draft'])
                    ->whereBetween('end_date', [now()->toDateString(), now()->addDays(60)->toDateString()])
                    ->count(),
                'expired' => Contract::forOrganization($organizationId)->where('status', 'Expired')->count(),
            ],
        ]);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        Contract::create($this->contractData($request) + [
            'organization_id' => $this->organizationId($request),
        ]);

        return redirect()
            ->route('hrm.contracts.index')
            ->with('success', 'Contract created successfully.');
    }

    public function update(ContractRequest $request, Contract $contract): RedirectResponse
    {
        abort_unless($contract->organization_id === $this->organizationId($request), 404);

        $data = $this->contractData($request);

        if ($request->hasFile('signed_contract_file') && $contract->signed_contract_path) {
            Storage::disk($this->contractDisk($contract->signed_contract_path))->delete($contract->signed_contract_path);
        }

        $contract->update($data);

        return redirect()
            ->route('hrm.contracts.index')
            ->with('success', 'Contract updated successfully.');
    }

    public function destroy(Request $request, Contract $contract): RedirectResponse
    {
        abort_unless($contract->organization_id === $this->organizationId($request), 404);

        if ($contract->signed_contract_path) {
            Storage::disk($this->contractDisk($contract->signed_contract_path))->delete($contract->signed_contract_path);
        }

        $contract->delete();

        return redirect()
            ->route('hrm.contracts.index')
            ->with('success', 'Contract deleted successfully.');
    }

    private function statuses(): array
    {
        return ['Draft', 'Active', 'Expired', 'Renewed', 'Terminated'];
    }

    private function contractData(ContractRequest $request): array
    {
        $data = $request->safe()->except('signed_contract_file');

        if ($request->hasFile('signed_contract_file')) {
            $data['signed_contract_path'] = $request
                ->file('signed_contract_file')
                ->store('contracts', 'local');
        }

        return $data;
    }

    private function contractDisk(string $path): string
    {
        return Storage::disk('local')->exists($path) ? 'local' : 'public';
    }
}
