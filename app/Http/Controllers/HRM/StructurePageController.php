<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\DepartmentRequest;
use App\Http\Requests\HRM\PositionRequest;
use App\Models\HRM\Department;
use App\Models\HRM\Employee;
use App\Models\HRM\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StructurePageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->organizationId($request);

        return view('hrm.structure.index', [
            'departments' => Department::query()
                ->where('organization_id', $organizationId)
                ->withCount(['employees', 'positions'])
                ->orderBy('name')
                ->get(),
            'positions' => Position::query()
                ->where('organization_id', $organizationId)
                ->with(['department'])
                ->withCount('employees')
                ->orderBy('title')
                ->get(),
            'orgChart' => $this->orgChart($organizationId),
        ]);
    }

    public function storeDepartment(DepartmentRequest $request): RedirectResponse
    {
        Department::create($request->validated() + [
            'organization_id' => $this->organizationId($request),
        ]);

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Department created successfully.');
    }

    public function updateDepartment(DepartmentRequest $request, Department $department): RedirectResponse
    {
        abort_unless($department->organization_id === $this->organizationId($request), 404);
        $department->update($request->validated());

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroyDepartment(Request $request, Department $department): RedirectResponse
    {
        abort_unless($department->organization_id === $this->organizationId($request), 404);

        $department->delete();

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Department deleted successfully.');
    }

    public function storePosition(PositionRequest $request): RedirectResponse
    {
        Position::create($request->validated() + [
            'organization_id' => $this->organizationId($request),
        ]);

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Position created successfully.');
    }

    public function updatePosition(PositionRequest $request, Position $position): RedirectResponse
    {
        abort_unless($position->organization_id === $this->organizationId($request), 404);
        $position->update($request->validated());

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Position updated successfully.');
    }

    public function destroyPosition(Request $request, Position $position): RedirectResponse
    {
        abort_unless($position->organization_id === $this->organizationId($request), 404);

        $position->delete();

        return redirect()
            ->route('hrm.structure.index')
            ->with('success', 'Position deleted successfully.');
    }

    private function orgChart(int $organizationId): array
    {
        $employees = Employee::query()
            ->forOrganization($organizationId)
            ->with(['department', 'position'])
            ->whereNull('deleted_at')
            ->orderBy('full_name')
            ->get();

        $bySupervisor = $employees->groupBy(fn (Employee $employee) => (int) ($employee->supervisor_id ?? 0));
        $employeeIds = $employees->pluck('id')->all();
        $roots = $employees
            ->filter(fn (Employee $employee) => ! $employee->supervisor_id || ! in_array((int) $employee->supervisor_id, $employeeIds, true))
            ->values();

        if ($roots->isEmpty()) {
            $roots = $employees;
        }

        return $roots
            ->map(fn (Employee $employee) => $this->orgChartNode($employee, $bySupervisor))
            ->values()
            ->all();
    }

    private function orgChartNode(Employee $employee, Collection $bySupervisor, array $visited = []): array
    {
        $visited[] = $employee->id;

        return [
            'id' => $employee->id,
            'name' => $employee->full_name,
            'code' => $employee->employee_code,
            'position' => $employee->position?->title ?? 'Unassigned position',
            'department' => $employee->department?->name ?? 'Unassigned department',
            'status' => $employee->employment_status,
            'children' => ($bySupervisor->get($employee->id) ?? collect())
                ->reject(fn (Employee $directReport) => in_array($directReport->id, $visited, true))
                ->map(fn (Employee $directReport) => $this->orgChartNode($directReport, $bySupervisor, $visited))
                ->values()
                ->all(),
        ];
    }
}
