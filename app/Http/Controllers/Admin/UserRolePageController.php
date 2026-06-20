<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Models\HRM\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserRolePageController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): View
    {
        $organizationId = $this->selectedOrganizationId($request);
        $search = $request->string('search')->toString();

        $employeesByEmail = Employee::query()
            ->where('organization_id', $organizationId)
            ->whereNotNull('email')
            ->get(['id', 'full_name', 'employee_code', 'email'])
            ->keyBy(fn (Employee $employee) => strtolower($employee->email));

        return view('admin.users.index', [
            'users' => User::query()
                ->where('organization_id', $organizationId)
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('role', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString(),
            'employeesByEmail' => $employeesByEmail,
            'roles' => $this->roles($request),
            'selectedOrganizationId' => $organizationId,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in($this->roles($request))],
            'organization_id' => ['nullable', Rule::exists('organizations', 'id')],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['organization_id'] = $this->userOrganizationId($request, $validated);

        User::create($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->organization_id === $this->organizationId($request), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in($this->roles($request))],
            'organization_id' => ['nullable', Rule::exists('organizations', 'id')],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'organization_id' => $this->userOrganizationId($request, $validated),
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
            $user->force_password_reset = false;
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    private function roles(Request $request): array
    {
        return ['NGO Admin', 'HR Admin', 'Supervisor', 'Employee', 'Finance Manager'];
    }

    private function selectedOrganizationId(Request $request): int
    {
        return $this->organizationId($request);
    }

    private function userOrganizationId(Request $request, array $validated): int
    {
        return $this->organizationId($request);
    }
}
