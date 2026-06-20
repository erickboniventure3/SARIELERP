<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PlatformModule;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationPageController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        return view('admin.organizations.index', [
            'organizations' => Organization::query()
                ->with(['modules', 'ngoAdmins'])
                ->withCount('users')
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%")
                            ->orWhere('contact_email', 'like', "%{$search}%")
                            ->orWhere('plan', 'like', "%{$search}%")
                            ->orWhere('subscription_status', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString(),
            'search' => $search,
            'plans' => $this->plans(),
            'subscriptionStatuses' => $this->subscriptionStatuses(),
            'billingStatuses' => $this->billingStatuses(),
            'moduleCatalog' => PlatformModule::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'moduleStatuses' => $this->moduleStatuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateOrganization($request);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);

        Organization::create($validated);

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'Organization created successfully.');
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $this->validateOrganization($request, $organization);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);

        $organization->update($validated);

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'Organization updated successfully.');
    }

    public function updateStatus(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_status' => ['required', Rule::in($this->subscriptionStatuses())],
            'billing_status' => ['required', Rule::in($this->billingStatuses())],
        ]);

        $organization->update($validated);

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'Organization status updated successfully.');
    }

    public function updateModules(Request $request, Organization $organization): RedirectResponse
    {
        $modules = PlatformModule::query()->where('is_active', true)->get();
        $payload = $request->input('modules', []);

        foreach ($modules as $module) {
            $modulePayload = $payload[$module->id] ?? [];
            $status = $modulePayload['status'] ?? 'Inactive';

            abort_unless(in_array($status, $this->moduleStatuses(), true), 422);

            $organization->modules()->syncWithoutDetaching([
                $module->id => [
                    'status' => $status,
                    'activated_at' => in_array($status, ['Active', 'Trial'], true)
                        ? ($modulePayload['activated_at'] ?? now()->toDateString())
                        : null,
                    'expires_at' => $modulePayload['expires_at'] ?? null,
                    'source_plan' => $organization->plan,
                ],
            ]);
        }

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'Organization modules updated successfully.');
    }

    public function storeAdmin(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $this->validateOrganizationAdmin($request);

        $organization->users()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'NGO Admin',
        ]);

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'NGO Admin account created successfully.');
    }

    public function updateAdmin(Request $request, Organization $organization, User $user): RedirectResponse
    {
        abort_unless($user->organization_id === $organization->id && $user->role === 'NGO Admin', 404);

        $validated = $this->validateOrganizationAdmin($request, $user);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
            $user->force_password_reset = false;
        }

        $user->save();

        return redirect()
            ->route('admin.organizations.index')
            ->with('success', 'NGO Admin account updated successfully.');
    }

    private function validateOrganization(Request $request, ?Organization $organization = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'alpha_dash',
                'max:100',
                Rule::unique('organizations', 'slug')->ignore($organization?->id),
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'plan' => ['required', Rule::in($this->plans())],
            'subscription_status' => ['required', Rule::in($this->subscriptionStatuses())],
            'billing_status' => ['required', Rule::in($this->billingStatuses())],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);
    }

    private function validateOrganizationAdmin(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
    }

    private function plans(): array
    {
        return ['Free Trial', 'Basic', 'Standard', 'Premium'];
    }

    private function subscriptionStatuses(): array
    {
        return ['Trial', 'Active', 'Suspended', 'Cancelled'];
    }

    private function billingStatuses(): array
    {
        return ['Current', 'Past Due', 'Grace Period', 'Blocked'];
    }

    private function moduleStatuses(): array
    {
        return ['Active', 'Trial', 'Suspended', 'Inactive'];
    }
}
