<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\EmployeeRequest;
use App\Models\HRM\Department;
use App\Models\HRM\Employee;
use App\Models\HRM\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();
        $summaryQuery = Employee::query()->forOrganization($organizationId);

        return view('hrm.employees.index', [
            'employees' => Employee::query()
                ->forOrganization($organizationId)
                ->with(['department', 'position', 'supervisor'])
                ->when($status !== '', fn ($query) => $query->where('employment_status', $status))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('employee_code', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'departments' => Department::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get(),
            'positions' => Position::query()
                ->where('organization_id', $organizationId)
                ->with('department')
                ->orderBy('title')
                ->get(),
            'supervisors' => Employee::query()
                ->forOrganization($organizationId)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'employee_code']),
            'statuses' => $this->statuses(),
            'genders' => $this->genders(),
            'status' => $status,
            'search' => $search,
            'summary' => [
                'total' => (clone $summaryQuery)->count(),
                'active' => (clone $summaryQuery)->where('employment_status', 'Active')->count(),
                'on_leave' => (clone $summaryQuery)->where('employment_status', 'On Leave')->count(),
                'incomplete_contact' => (clone $summaryQuery)
                    ->where(function ($query) {
                        $query->whereNull('email')
                            ->orWhereNull('phone')
                            ->orWhereNull('emergency_contact');
                    })
                    ->count(),
            ],
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        Employee::create($request->validated() + [
            'organization_id' => $this->organizationId($request),
        ]);

        return redirect()
            ->route('hrm.employees.index')
            ->with('success', 'Employee created successfully.');
    }

    public function edit(Request $request, Employee $employee): View
    {
        $organizationId = $this->organizationId($request);
        abort_unless($employee->organization_id === $organizationId, 404);

        return view('hrm.employees.edit', [
            'employee' => $employee->load(['department', 'position', 'supervisor']),
            'departments' => Department::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get(),
            'positions' => Position::query()
                ->where('organization_id', $organizationId)
                ->with('department')
                ->orderBy('title')
                ->get(),
            'supervisors' => Employee::query()
                ->forOrganization($organizationId)
                ->whereKeyNot($employee->id)
                ->orderBy('full_name')
                ->get(['id', 'full_name', 'employee_code']),
            'statuses' => $this->statuses(),
            'genders' => $this->genders(),
        ]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->organization_id === $this->organizationId($request), 404);
        $employee->update($request->validated());

        return redirect()
            ->route('hrm.employees.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->organization_id === $this->organizationId($request), 404);
        $employee->update(['employment_status' => 'Terminated']);
        $employee->delete();

        return redirect()
            ->route('hrm.employees.index')
            ->with('success', 'Employee deactivated successfully.');
    }

    private function statuses(): array
    {
        return ['Active', 'On Leave', 'Suspended', 'Resigned', 'Terminated'];
    }

    private function genders(): array
    {
        return ['Female', 'Male', 'Other'];
    }
}
