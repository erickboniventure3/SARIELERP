<?php

namespace Database\Seeders;

use App\Models\BackupRun;
use App\Models\LoginActivity;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlatformDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->plans();
        $this->settings();
        $this->billing();
        $this->security();
        $this->support();
        $this->backups();
    }

    private function plans(): void
    {
        $plans = [
            ['name' => 'Free Trial', 'code' => 'trial', 'monthly_price' => 0, 'max_users' => 10, 'storage_gb' => 2, 'features' => ['Core HR', 'Leave', 'Attendance']],
            ['name' => 'Basic', 'code' => 'basic', 'monthly_price' => 49, 'max_users' => 25, 'storage_gb' => 10, 'features' => ['Core HR', 'Leave', 'Attendance', 'Documents']],
            ['name' => 'Standard', 'code' => 'standard', 'monthly_price' => 149, 'max_users' => 100, 'storage_gb' => 50, 'features' => ['Payroll', 'Timesheets', 'Reports', 'Support']],
            ['name' => 'Premium', 'code' => 'premium', 'monthly_price' => 299, 'max_users' => null, 'storage_gb' => 200, 'features' => ['Multi-branch', 'Advanced reports', 'Priority support', 'API access']],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['code' => $plan['code']], $plan + ['is_active' => true]);
        }
    }

    private function settings(): void
    {
        $settings = [
            ['group' => 'Email', 'key' => 'smtp_host', 'value' => 'smtp.sarielerp.test'],
            ['group' => 'Email', 'key' => 'smtp_username', 'value' => 'Configured', 'is_secret' => true],
            ['group' => 'SMS', 'key' => 'provider', 'value' => 'Demo SMS Gateway'],
            ['group' => 'Branding', 'key' => 'default_logo', 'value' => 'SarielERP'],
            ['group' => 'Localization', 'key' => 'currency', 'value' => 'USD'],
            ['group' => 'Localization', 'key' => 'timezone', 'value' => 'Africa/Dar_es_Salaam'],
            ['group' => 'Backups', 'key' => 'schedule', 'value' => 'Daily at 01:00'],
            ['group' => 'Security', 'key' => 'two_factor_auth', 'value' => 'Optional'],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::updateOrCreate(
                ['group' => $setting['group'], 'key' => $setting['key']],
                ['value' => $setting['value'], 'is_secret' => $setting['is_secret'] ?? false]
            );
        }
    }

    private function billing(): void
    {
        Organization::query()->get()->each(function (Organization $organization): void {
            SubscriptionInvoice::updateOrCreate(
                ['invoice_number' => 'INV-'.str_pad((string) $organization->id, 5, '0', STR_PAD_LEFT).'-202606'],
                [
                    'organization_id' => $organization->id,
                    'plan' => $organization->plan,
                    'amount' => match ($organization->plan) {
                        'Enterprise', 'Premium' => 299,
                        'Growth', 'Standard' => 149,
                        default => 49,
                    },
                    'currency' => 'USD',
                    'billing_period_start' => now()->startOfMonth()->toDateString(),
                    'billing_period_end' => now()->endOfMonth()->toDateString(),
                    'due_date' => now()->addDays(10)->toDateString(),
                    'paid_at' => $organization->billing_status === 'Current' ? now()->subDays(2)->toDateString() : null,
                    'status' => $organization->billing_status === 'Current' ? 'Paid' : 'Overdue',
                ]
            );
        });
    }

    private function security(): void
    {
        User::query()->limit(8)->get()->each(function (User $user, int $index): void {
            LoginActivity::updateOrCreate(
                ['email' => $user->email, 'logged_in_at' => now()->subHours($index + 1)],
                [
                    'organization_id' => $user->organization_id,
                    'user_id' => $user->id,
                    'ip_address' => '196.249.10.'.(20 + $index),
                    'user_agent' => 'Demo Browser',
                    'status' => $index === 3 ? 'Failed' : 'Successful',
                    'is_suspicious' => $index === 3,
                ]
            );
        });
    }

    private function support(): void
    {
        $tickets = [
            ['ticket_number' => 'SUP-1001', 'subject' => 'Payroll approval workflow question', 'priority' => 'Normal', 'status' => 'In Progress'],
            ['ticket_number' => 'SUP-1002', 'subject' => 'Tenant storage close to plan limit', 'priority' => 'High', 'status' => 'Open'],
            ['ticket_number' => 'SUP-1003', 'subject' => 'SMTP sender verification', 'priority' => 'Low', 'status' => 'Waiting on Tenant'],
        ];

        $organizationIds = Organization::query()->pluck('id')->values();

        foreach ($tickets as $index => $ticket) {
            SupportTicket::updateOrCreate(
                ['ticket_number' => $ticket['ticket_number']],
                $ticket + [
                    'organization_id' => $organizationIds[$index % max($organizationIds->count(), 1)] ?? null,
                    'assigned_to' => 'Platform Support',
                    'last_activity_at' => now()->subHours($index + 2),
                ]
            );
        }
    }

    private function backups(): void
    {
        foreach (['Scheduled', 'Manual', 'Scheduled'] as $index => $type) {
            BackupRun::updateOrCreate(
                ['backup_type' => $type, 'started_at' => now()->subDays($index)->setTime(1, 0)],
                [
                    'status' => $index === 2 ? 'Completed' : 'Completed',
                    'storage_location' => 'local-backups/sarielerp-'.$index.'.zip',
                    'size_bytes' => 420000000 + ($index * 72000000),
                    'finished_at' => now()->subDays($index)->setTime(1, 18),
                    'notes' => 'Demo backup verification completed.',
                ]
            );
        }
    }
}
