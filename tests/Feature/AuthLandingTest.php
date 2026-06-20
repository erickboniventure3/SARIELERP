<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\ModuleSubscriptionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_lands_in_platform_console(): void
    {
        $organization = $this->organization();
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Super Admin',
            'email' => 'superadmin@example.test',
        ]);

        $this
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.platform.overview'));

        $this
            ->actingAs($user)
            ->get(route('admin.platform.overview'))
            ->assertOk()
            ->assertSee('Platform Console');
    }

    public function test_ngo_admin_lands_in_organization_dashboard(): void
    {
        $organization = $this->organization();
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'NGO Admin',
            'email' => 'admin@example.test',
        ]);

        $this
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($organization->name);
    }

    public function test_employee_lands_in_self_service(): void
    {
        $organization = $this->organization();
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Employee',
            'email' => 'employee@example.test',
        ]);

        $this
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('self-service.index'));

        $this
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_finance_manager_lands_in_payroll_runs(): void
    {
        $organization = $this->organization();
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'Finance Manager',
            'email' => 'finance@example.test',
        ]);

        $this
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('payroll.runs.index'));
    }

    public function test_user_can_request_password_reset_link(): void
    {
        Notification::fake();

        $organization = $this->organization();
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'HR Admin',
            'email' => 'reset@example.test',
        ]);

        $this
            ->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $organization = $this->organization();
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'HR Admin',
            'email' => 'token-reset@example.test',
            'force_password_reset' => true,
        ]);
        $token = Password::broker()->createToken($user);

        $this
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertTrue(Hash::check('NewPass123', $user->password));
        $this->assertFalse($user->force_password_reset);
    }

    public function test_mfa_enabled_user_must_complete_email_code_challenge(): void
    {
        Mail::fake();

        $organization = $this->organization();
        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'HR Admin',
            'email' => 'mfa@example.test',
            'two_factor_enabled' => true,
        ]);

        $this
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.show'))
            ->assertSessionHas('mfa.user_id', $user->id);

        $this->assertGuest();

        $user->forceFill([
            'two_factor_code' => Hash::make('123456'),
            'two_factor_expires_at' => now()->addMinutes(10),
        ])->save();

        $this
            ->withSession([
                'mfa.user_id' => $user->id,
                'mfa.email' => $user->email,
                'mfa.remember' => false,
            ])
            ->post(route('two-factor.verify'), ['code' => '123456'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->two_factor_code);
    }

    private function organization(): Organization
    {
        $organization = Organization::create([
            'name' => 'Landing Test NGO',
            'slug' => 'landing-test-ngo',
            'plan' => 'Basic',
            'subscription_status' => 'Active',
            'billing_status' => 'Current',
        ]);

        $this->seed(ModuleSubscriptionSeeder::class);

        return $organization;
    }
}
