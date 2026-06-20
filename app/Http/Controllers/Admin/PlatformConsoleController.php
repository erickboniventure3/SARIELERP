<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\HRM\HrAuditLog;
use App\Models\LoginActivity;
use App\Models\Organization;
use App\Models\OrganizationModule;
use App\Models\PlatformSetting;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Backup\SystemBackupService;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformConsoleController extends Controller
{
    public function overview(): View
    {
        return view('admin.platform.overview', [
            'metrics' => [
                'organizations' => Organization::query()->count(),
                'activeSubscriptions' => Organization::query()->where('subscription_status', 'Active')->count(),
                'expiredSubscriptions' => Organization::query()
                    ->whereDate('subscription_ends_at', '<', today())
                    ->whereNotIn('subscription_status', ['Cancelled'])
                    ->count(),
                'users' => User::query()->count(),
                'activeModules' => OrganizationModule::query()->whereIn('status', ['Active', 'Trial'])->count(),
                'revenueThisMonth' => SubscriptionInvoice::query()
                    ->where('status', 'Paid')
                    ->whereBetween('paid_at', [today()->startOfMonth(), today()->endOfMonth()])
                    ->sum('amount'),
                'storageGb' => BackupRun::query()->sum('size_bytes') / 1024 / 1024 / 1024,
                'openTickets' => SupportTicket::query()->whereNotIn('status', ['Resolved', 'Closed'])->count(),
            ],
            'organizations' => Organization::query()
                ->withCount('users')
                ->latest()
                ->limit(6)
                ->get(),
            'recentActivities' => HrAuditLog::query()
                ->with('organization')
                ->latest()
                ->limit(8)
                ->get(),
            'supportTickets' => SupportTicket::query()
                ->with('organization')
                ->whereNotIn('status', ['Resolved', 'Closed'])
                ->latest('last_activity_at')
                ->limit(5)
                ->get(),
            'backupRuns' => BackupRun::query()->latest('started_at')->limit(4)->get(),
        ]);
    }

    public function subscriptions(): View
    {
        return view('admin.platform.subscriptions', [
            'plans' => SubscriptionPlan::query()->orderBy('monthly_price')->get(),
            'invoices' => SubscriptionInvoice::query()
                ->with('organization')
                ->latest('due_date')
                ->paginate(12),
            'summary' => [
                'paid' => SubscriptionInvoice::query()->where('status', 'Paid')->sum('amount'),
                'overdue' => SubscriptionInvoice::query()->where('status', 'Overdue')->sum('amount'),
                'activePlans' => SubscriptionPlan::query()->where('is_active', true)->count(),
                'trialTenants' => Organization::query()->where('subscription_status', 'Trial')->count(),
            ],
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash', 'max:100'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'storage_gb' => ['nullable', 'integer', 'min:1'],
            'features' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        SubscriptionPlan::updateOrCreate(
            ['code' => $validated['code']],
            [
                'name' => $validated['name'],
                'monthly_price' => $validated['monthly_price'],
                'max_users' => $validated['max_users'] ?? null,
                'storage_gb' => $validated['storage_gb'] ?? null,
                'features' => collect(explode("\n", $validated['features'] ?? ''))
                    ->map(fn (string $feature) => trim($feature))
                    ->filter()
                    ->values()
                    ->all(),
                'is_active' => $request->boolean('is_active'),
            ]
        );

        return redirect()
            ->route('admin.platform.subscriptions')
            ->with('success', 'Subscription plan saved successfully.');
    }

    public function security(): View
    {
        return view('admin.platform.security', [
            'loginActivities' => LoginActivity::query()
                ->with('organization')
                ->latest('logged_in_at')
                ->paginate(15),
            'auditLogs' => HrAuditLog::query()
                ->with('organization')
                ->latest()
                ->limit(15)
                ->get(),
            'summary' => [
                'suspicious' => LoginActivity::query()->where('is_suspicious', true)->count(),
                'failedLogins' => LoginActivity::query()->where('status', 'Failed')->count(),
                'auditEvents' => HrAuditLog::query()->count(),
                'activeUsers' => User::query()->count(),
            ],
        ]);
    }

    public function users(Request $request): View
    {
        $search = $request->string('search')->toString();
        $organizationId = $request->integer('organization_id');

        return view('admin.platform.users', [
            'users' => User::query()
                ->with('organization')
                ->whereIn('role', $this->platformUserRoles())
                ->when($organizationId > 0, fn ($query) => $query->where('organization_id', $organizationId))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('role', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'roles' => $this->platformUserRoles(),
            'selectedOrganizationId' => $organizationId,
            'search' => $search,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $this->validatePlatformUser($request);

        User::create($validated);

        return redirect()
            ->route('admin.platform.users')
            ->with('success', 'Platform user saved successfully.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->authorizePlatformUserManagement($user);

        $validated = $this->validatePlatformUser($request, $user);

        if ($user->role === 'Super Admin' && $validated['role'] !== 'Super Admin' && User::where('role', 'Super Admin')->count() <= 1) {
            return back()->withErrors(['role' => 'At least one Super Admin account is required.']);
        }

        if ($request->user()->is($user) && $validated['role'] !== 'Super Admin') {
            return back()->withErrors(['role' => 'You cannot remove your own Super Admin role.']);
        }

        $user->fill([
            'organization_id' => $validated['organization_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
            $user->force_password_reset = false;
        }

        $user->save();

        return redirect()
            ->route('admin.platform.users', ['organization_id' => $user->organization_id])
            ->with('success', 'Platform user updated successfully.');
    }

    public function system(): View
    {
        $settings = PlatformSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group');

        return view('admin.platform.system', [
            'settings' => $settings,
            'tickets' => SupportTicket::query()
                ->with('organization')
                ->latest('last_activity_at')
                ->limit(10)
                ->get(),
            'backups' => BackupRun::query()->latest('started_at')->limit(10)->get(),
            'usage' => [
                'organizations' => Organization::query()->count(),
                'activeModules' => OrganizationModule::query()->whereIn('status', ['Active', 'Trial'])->count(),
                'supportTickets' => SupportTicket::query()->count(),
                'usersByRole' => User::query()
                    ->select('role', DB::raw('count(*) as total'))
                    ->groupBy('role')
                    ->orderBy('role')
                    ->pluck('total', 'role'),
            ],
        ]);
    }

    public function reports(Request $request): View
    {
        $dateFrom = $request->date('date_from')?->toDateString() ?? now()->startOfYear()->toDateString();
        $dateTo = $request->date('date_to')?->toDateString() ?? now()->toDateString();

        if (Carbon::parse($dateFrom)->greaterThan(Carbon::parse($dateTo))) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $organizations = Organization::query()
            ->withCount('users')
            ->orderBy('name')
            ->get();

        $invoices = SubscriptionInvoice::query()
            ->with('organization')
            ->whereBetween('due_date', [$dateFrom, $dateTo])
            ->latest('due_date')
            ->get();

        $users = User::query()
            ->whereBetween('created_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()])
            ->get(['id', 'organization_id', 'role', 'created_at']);

        return view('admin.platform.reports', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'organizationReport' => [
                'total' => $organizations->count(),
                'by_status' => $organizations->groupBy('subscription_status')->map->count(),
                'by_plan' => $organizations->groupBy('plan')->map->count(),
                'rows' => $organizations,
            ],
            'subscriptionReport' => [
                'active' => $organizations->where('subscription_status', 'Active')->count(),
                'trial' => $organizations->where('subscription_status', 'Trial')->count(),
                'suspended' => $organizations->where('subscription_status', 'Suspended')->count(),
                'cancelled' => $organizations->where('subscription_status', 'Cancelled')->count(),
                'expiring_soon' => $organizations
                    ->filter(fn (Organization $organization) => $organization->subscription_ends_at
                        && $organization->subscription_ends_at->betweenIncluded(today(), today()->addDays(30)))
                    ->count(),
            ],
            'revenueReport' => [
                'paid' => $invoices->where('status', 'Paid')->sum('amount'),
                'overdue' => $invoices->where('status', 'Overdue')->sum('amount'),
                'issued' => $invoices->where('status', 'Issued')->sum('amount'),
                'by_status' => $invoices->groupBy('status')->map(fn ($items) => $items->sum('amount')),
                'rows' => $invoices,
            ],
            'userGrowthReport' => [
                'new_users' => $users->count(),
                'by_role' => $users->groupBy('role')->map->count(),
                'by_month' => $users
                    ->groupBy(fn (User $user) => $user->created_at->format('Y-m'))
                    ->map->count()
                    ->sortKeys(),
            ],
            'usageReport' => [
                'organizations' => Organization::query()->count(),
                'active_modules' => OrganizationModule::query()->whereIn('status', ['Active', 'Trial'])->count(),
                'invoices' => SubscriptionInvoice::query()->whereBetween('due_date', [$dateFrom, $dateTo])->count(),
                'login_events' => LoginActivity::query()
                    ->whereBetween('logged_in_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()])
                    ->count(),
                'storage_gb' => BackupRun::query()->sum('size_bytes') / 1024 / 1024 / 1024,
                'support_tickets' => SupportTicket::query()->count(),
            ],
            'auditReport' => [
                'events' => HrAuditLog::query()
                    ->with('organization')
                    ->whereBetween('created_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()])
                    ->latest()
                    ->limit(20)
                    ->get(),
                'by_action' => HrAuditLog::query()
                    ->whereBetween('created_at', [Carbon::parse($dateFrom)->startOfDay(), Carbon::parse($dateTo)->endOfDay()])
                    ->get(['action'])
                    ->groupBy('action')
                    ->map->count()
                    ->sortDesc()
                    ->take(10),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['settings'] ?? [] as $id => $value) {
            PlatformSetting::query()->whereKey($id)->update(['value' => $value]);
        }

        return redirect()
            ->route('admin.platform.system')
            ->with('success', 'Platform settings updated successfully.');
    }

    public function updateTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Open,In Progress,Waiting on Tenant,Resolved,Closed'],
            'assigned_to' => ['nullable', 'string', 'max:255'],
        ]);

        $ticket->update($validated + ['last_activity_at' => now()]);

        return redirect()
            ->route('admin.platform.system')
            ->with('success', 'Support ticket updated successfully.');
    }

    public function triggerBackup(Request $request, SystemBackupService $backups): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $run = $backups->run(
            type: 'Manual',
            notes: $validated['notes'] ?? 'Manual backup requested from Super Admin console.'
        );

        return redirect()
            ->route('admin.platform.system')
            ->with('success', 'Manual backup completed: '.$run->storage_location);
    }

    public function lockUser(Request $request, User $user): RedirectResponse
    {
        $this->authorizePlatformUserManagement($user);
        abort_if($request->user()->is($user), 422, 'You cannot lock your own account.');

        $user->update(['locked_at' => now()]);

        return redirect()
            ->route('admin.platform.security')
            ->with('success', 'User account locked.');
    }

    public function unlockUser(User $user): RedirectResponse
    {
        $this->authorizePlatformUserManagement($user);

        $user->update(['locked_at' => null]);

        return redirect()
            ->route('admin.platform.security')
            ->with('success', 'User account unlocked.');
    }

    public function forceUserPasswordReset(User $user): RedirectResponse
    {
        $this->authorizePlatformUserManagement($user);

        $user->update(['force_password_reset' => true]);

        return redirect()
            ->route('admin.platform.security')
            ->with('success', 'User will be required to reset password.');
    }

    private function validatePlatformUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'organization_id' => ['required', Rule::exists('organizations', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in($this->platformUserRoles())],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
    }

    private function platformUserRoles(): array
    {
        return ['Super Admin', 'NGO Admin'];
    }

    private function authorizePlatformUserManagement(User $user): void
    {
        abort_unless(in_array($user->role, $this->platformUserRoles(), true), 404);
    }
}
