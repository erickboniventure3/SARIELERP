<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\SalaryStructureRequest;
use App\Models\HRM\Employee;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollStatutoryItem;
use App\Models\HRM\SalaryGrade;
use App\Models\HRM\SalaryStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalarySetupPageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);

        $employees = Employee::query()
            ->where('organization_id', $organizationId)
            ->whereIn('employment_status', ['Active', 'On Leave'])
            ->with(['department', 'position'])
            ->orderBy('full_name')
            ->get();

        $salaryStructures = SalaryStructure::query()
            ->where('organization_id', $organizationId)
            ->with(['employee.department', 'employee.position'])
            ->latest('is_active')
            ->latest()
            ->get();

        $allowances = PayrollAllowance::query()
            ->where('organization_id', $organizationId)
            ->whereNull('payroll_item_id')
            ->with('employee')
            ->latest()
            ->get();

        $deductions = PayrollDeduction::query()
            ->where('organization_id', $organizationId)
            ->whereNull('payroll_item_id')
            ->with('employee')
            ->latest()
            ->get();

        $statutoryItems = PayrollStatutoryItem::query()
            ->where('organization_id', $organizationId)
            ->latest('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $salaryGrades = SalaryGrade::query()
            ->where('organization_id', $organizationId)
            ->orderBy('code')
            ->get();

        return view('payroll.salary-setup.index', [
            'employees' => $employees,
            'salaryStructures' => $salaryStructures,
            'salaryGrades' => $salaryGrades,
            'salaryGradeLookup' => $salaryGrades->keyBy('code'),
            'allowances' => $allowances,
            'deductions' => $deductions,
            'statutoryItems' => $statutoryItems,
            'allowanceTypes' => $this->allowanceTypes(),
            'deductionTypes' => $this->deductionTypes(),
            'statutoryTypes' => $this->statutoryTypes(),
            'statutoryCalculationTypes' => $this->statutoryCalculationTypes(),
            'allowanceTotals' => $allowances->where('is_recurring', true)->groupBy('employee_id')->map->sum('amount'),
            'deductionTotals' => $deductions->where('is_recurring', true)->groupBy('employee_id')->map->sum('amount'),
            'summary' => [
                'active_salaries' => $salaryStructures->where('is_active', true)->count(),
                'basic_total' => $salaryStructures->where('is_active', true)->sum('basic_salary'),
                'allowance_total' => $allowances->where('is_recurring', true)->sum('amount'),
                'deduction_total' => $deductions->where('is_recurring', true)->sum('amount'),
                'statutory_count' => $statutoryItems->where('is_active', true)->count(),
            ],
        ]);
    }

    public function storeSalary(SalaryStructureRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        SalaryStructure::updateOrCreate(
            [
                'organization_id' => $this->organizationId($request),
                'employee_id' => (int) $data['employee_id'],
            ],
            $data + ['organization_id' => $this->organizationId($request)]
        );

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Salary structure saved successfully.');
    }

    public function updateSalary(SalaryStructureRequest $request, SalaryStructure $salaryStructure): RedirectResponse
    {
        abort_unless($salaryStructure->organization_id === $this->organizationId($request), 404);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $salaryStructure->update($data);

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Salary structure updated successfully.');
    }

    public function storeAllowance(Request $request): RedirectResponse
    {
        PayrollAllowance::create($this->validatePayItem($request, $this->allowanceTypes()) + [
            'organization_id' => $this->organizationId($request),
            'is_recurring' => $request->boolean('is_recurring'),
        ]);

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Allowance saved successfully.');
    }

    public function destroyAllowance(Request $request, PayrollAllowance $allowance): RedirectResponse
    {
        abort_unless($allowance->organization_id === $this->organizationId($request), 404);
        $allowance->delete();

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Allowance removed successfully.');
    }

    public function storeDeduction(Request $request): RedirectResponse
    {
        PayrollDeduction::create($this->validatePayItem($request, $this->deductionTypes()) + [
            'organization_id' => $this->organizationId($request),
            'is_recurring' => $request->boolean('is_recurring'),
        ]);

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Deduction saved successfully.');
    }

    public function destroyDeduction(Request $request, PayrollDeduction $deduction): RedirectResponse
    {
        abort_unless($deduction->organization_id === $this->organizationId($request), 404);
        $deduction->delete();

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Deduction removed successfully.');
    }

    public function storeStatutoryItem(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $validated = $this->validateStatutoryItem($request, $organizationId);

        PayrollStatutoryItem::updateOrCreate(
            ['organization_id' => $organizationId, 'name' => $validated['name']],
            $validated + [
                'organization_id' => $organizationId,
                'is_active' => $request->boolean('is_active'),
            ]
        );

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Statutory payroll item saved successfully.');
    }

    public function destroyStatutoryItem(Request $request, PayrollStatutoryItem $statutoryItem): RedirectResponse
    {
        abort_unless($statutoryItem->organization_id === $this->organizationId($request), 404);
        $statutoryItem->delete();

        return redirect()
            ->route('payroll.salary-setup.index')
            ->with('success', 'Statutory payroll item removed successfully.');
    }

    private function validatePayItem(Request $request, array $types): array
    {
        $organizationId = $this->organizationId($request);

        return $request->validate([
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in($types)],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function validateStatutoryItem(Request $request, int $organizationId): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'type' => ['required', Rule::in($this->statutoryTypes())],
            'calculation_type' => ['required', Rule::in($this->statutoryCalculationTypes())],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if ($validated['calculation_type'] === 'Fixed Amount' && ($validated['amount'] ?? null) === null) {
            abort(422, 'Amount is required for fixed statutory payroll items.');
        }

        if ($validated['calculation_type'] !== 'Fixed Amount' && ($validated['rate'] ?? null) === null) {
            abort(422, 'Rate is required for percentage statutory payroll items.');
        }

        return $validated;
    }

    private function allowanceTypes(): array
    {
        return ['Housing', 'Transport', 'Communication', 'Responsibility', 'Field', 'Other'];
    }

    private function deductionTypes(): array
    {
        return ['PAYE', 'Social Security', 'Health Insurance', 'Loan', 'Salary Advance', 'Other'];
    }

    private function statutoryTypes(): array
    {
        return ['Allowance', 'Deduction', 'Employer Contribution'];
    }

    private function statutoryCalculationTypes(): array
    {
        return ['Fixed Amount', 'Percent of Basic', 'Percent of Gross'];
    }
}
