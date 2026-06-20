<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class SarielErpServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ($this->permissions() as $permission) {
            Gate::define($permission, fn ($user = null) => $this->allows($user, $permission));
        }
    }

    private function allows($user, string $permission): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->role === 'Admin') {
            return true;
        }

        if (! Schema::hasTable('role_permissions')) {
            return false;
        }

        return \DB::table('role_permissions')
            ->where('role', $user->role)
            ->where('permission', $permission)
            ->exists();
    }

    private function permissions(): array
    {
        return [
            'dashboard.view',
            'employee.portal',
            'ngo.modules.view',
            'hrm.view',
            'hrm.manage',
            'platform.manage',
            'users.manage',
            'hrm.leave.request',
            'hrm.leave.supervisor-approve',
            'hrm.leave.approve',
            'hrm.attendance.manage',
            'hrm.timesheets.submit',
            'hrm.timesheets.manage',
            'hrm.documents.download',
            'payroll.view',
            'payroll.manage',
            'payroll.process',
            'payroll.approve',
            'payroll.payslip.view-own',
            'advance.view',
            'advance.request',
            'advance.upload-evidence',
            'advance.supervisor-approve',
            'advance.finance-approve',
            'advance.pay',
            'advance.retire',
            'projects.view',
            'projects.manage',
        ];
    }
}
