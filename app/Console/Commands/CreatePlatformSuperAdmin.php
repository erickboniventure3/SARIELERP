<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Validator;

class CreatePlatformSuperAdmin extends Command
{
    protected $signature = 'platform:create-super-admin
        {email : Super Admin email address}
        {--name=Platform Super Admin : Super Admin display name}
        {--password= : Password. Leave empty to be prompted securely}
        {--organization=Sariel Platform : Organization name used to attach the platform user}';

    protected $description = 'Create or update a Platform Super Admin account without importing demo data.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $name = trim((string) $this->option('name'));
        $password = (string) ($this->option('password') ?: $this->secret('Password'));
        $organizationName = trim((string) $this->option('organization'));

        $validator = Validator::make([
            'email' => $email,
            'name' => $name,
            'password' => $password,
            'organization' => $organizationName,
        ], [
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
            'organization' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->callSilent('db:seed', [
            '--class' => RolePermissionSeeder::class,
            '--force' => true,
        ]);

        $organization = Organization::firstOrCreate(
            ['slug' => Str::slug($organizationName)],
            [
                'name' => $organizationName,
                'contact_email' => $email,
                'plan' => 'Premium',
                'subscription_status' => 'Active',
                'billing_status' => 'Current',
                'subscription_ends_at' => now()->addYear()->toDateString(),
            ]
        );

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'organization_id' => $organization->id,
                'name' => $name,
                'role' => 'Super Admin',
                'password' => $password,
                'locked_at' => null,
                'force_password_reset' => false,
                'two_factor_enabled' => false,
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
            ]
        );

        $this->info($user->wasRecentlyCreated ? 'Platform Super Admin created.' : 'Platform Super Admin updated.');
        $this->line('Email: '.$user->email);
        $this->line('Role: '.$user->role);
        $this->line('Organization: '.$organization->name);

        return self::SUCCESS;
    }
}
