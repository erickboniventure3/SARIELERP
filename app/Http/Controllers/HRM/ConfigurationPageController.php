<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\AdvancePolicy;
use App\Models\HRM\CompanyHoliday;
use App\Models\HRM\LeaveType;
use App\Models\HRM\SalaryGrade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfigurationPageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);

        return view('hrm.configuration.index', [
            'leaveTypes' => LeaveType::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get(),
            'holidays' => CompanyHoliday::query()
                ->where('organization_id', $organizationId)
                ->orderBy('holiday_date')
                ->get(),
            'salaryGrades' => SalaryGrade::query()
                ->where('organization_id', $organizationId)
                ->orderBy('code')
                ->get(),
            'advancePolicy' => AdvancePolicy::forOrganization($organizationId),
            'currencies' => ['TZS', 'USD', 'EUR', 'GBP'],
        ]);
    }

    public function storeLeaveType(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('leave_types', 'name')->where('organization_id', $organizationId),
            ],
            'default_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        LeaveType::create($validated + ['organization_id' => $organizationId]);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Leave type saved successfully.');
    }

    public function updateLeaveType(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_unless($leaveType->organization_id === $organizationId, 404);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('leave_types', 'name')
                    ->where('organization_id', $organizationId)
                    ->ignore($leaveType->id),
            ],
            'default_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        $leaveType->update($validated);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Leave type updated successfully.');
    }

    public function destroyLeaveType(Request $request, LeaveType $leaveType): RedirectResponse
    {
        abort_unless($leaveType->organization_id === $this->organizationId($request), 404);

        if ($leaveType->balances()->exists() || $leaveType->requests()->exists()) {
            return back()->withErrors(['leave_type' => 'This leave type is already used by balances or requests and cannot be deleted.']);
        }

        $leaveType->delete();

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Leave type deleted successfully.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'holiday_date' => ['required', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        CompanyHoliday::create($validated + [
            'organization_id' => $this->organizationId($request),
            'is_recurring' => (bool) ($validated['is_recurring'] ?? false),
        ]);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Holiday saved successfully.');
    }

    public function updateHoliday(Request $request, CompanyHoliday $holiday): RedirectResponse
    {
        abort_unless($holiday->organization_id === $this->organizationId($request), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'holiday_date' => ['required', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $holiday->update($validated + [
            'is_recurring' => (bool) ($validated['is_recurring'] ?? false),
        ]);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Holiday updated successfully.');
    }

    public function destroyHoliday(Request $request, CompanyHoliday $holiday): RedirectResponse
    {
        abort_unless($holiday->organization_id === $this->organizationId($request), 404);

        $holiday->delete();

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Holiday deleted successfully.');
    }

    public function storeSalaryGrade(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('salary_grades', 'code')->where('organization_id', $organizationId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'minimum_salary' => ['required', 'numeric', 'min:0'],
            'maximum_salary' => ['required', 'numeric', 'gte:minimum_salary'],
            'currency' => ['required', 'string', 'size:3'],
            'description' => ['nullable', 'string'],
        ]);

        SalaryGrade::create($validated + ['organization_id' => $organizationId]);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Salary grade saved successfully.');
    }

    public function updateSalaryGrade(Request $request, SalaryGrade $salaryGrade): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_unless($salaryGrade->organization_id === $organizationId, 404);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('salary_grades', 'code')
                    ->where('organization_id', $organizationId)
                    ->ignore($salaryGrade->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'minimum_salary' => ['required', 'numeric', 'min:0'],
            'maximum_salary' => ['required', 'numeric', 'gte:minimum_salary'],
            'currency' => ['required', 'string', 'size:3'],
            'description' => ['nullable', 'string'],
        ]);

        $salaryGrade->update($validated);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Salary grade updated successfully.');
    }

    public function destroySalaryGrade(Request $request, SalaryGrade $salaryGrade): RedirectResponse
    {
        abort_unless($salaryGrade->organization_id === $this->organizationId($request), 404);

        $salaryGrade->delete();

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Salary grade deleted successfully.');
    }

    public function updateAdvancePolicy(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'categories' => ['required', 'string', 'max:1000'],
            'maximum_amount' => ['nullable', 'numeric', 'min:1'],
            'default_retirement_days' => ['required', 'integer', 'min:1', 'max:365'],
            'require_project' => ['nullable', 'boolean'],
            'block_when_overdue' => ['nullable', 'boolean'],
            'require_evidence_for_retirement' => ['nullable', 'boolean'],
        ]);

        $categories = collect(preg_split('/\r\n|\r|\n/', $validated['categories']))
            ->map(fn (string $category) => trim($category))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($categories === []) {
            return back()
                ->withInput()
                ->withErrors(['categories' => 'Enter at least one advance category.']);
        }

        AdvancePolicy::forOrganization($organizationId)->update([
            'categories' => $categories,
            'maximum_amount' => $validated['maximum_amount'] ?? null,
            'default_retirement_days' => $validated['default_retirement_days'],
            'require_project' => (bool) ($validated['require_project'] ?? false),
            'block_when_overdue' => (bool) ($validated['block_when_overdue'] ?? false),
            'require_evidence_for_retirement' => (bool) ($validated['require_evidence_for_retirement'] ?? false),
        ]);

        return redirect()
            ->route('hrm.configuration.index')
            ->with('success', 'Advance policy updated successfully.');
    }
}
