<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('role_permissions')) {
            Schema::create('role_permissions', function ($table) {
                $table->id();
                $table->string('role');
                $table->string('permission');
                $table->timestamps();
                $table->unique(['role', 'permission']);
            });
        }

        $permissions = [
            'Super Admin' => [
                'dashboard.view',
                'platform.manage',
            ],
            'NGO Admin' => [
                'dashboard.view',
                'ngo.modules.view',
                'users.manage',
                'hrm.view',
                'hrm.manage',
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
                'advance.pay',
                'advance.retire',
                'projects.view',
                'projects.manage',
            ],
            'HR Admin' => [
                'dashboard.view',
                'ngo.modules.view',
                'hrm.view',
                'hrm.manage',
                'hrm.leave.request',
                'hrm.leave.supervisor-approve',
                'hrm.leave.approve',
                'hrm.attendance.manage',
                'hrm.timesheets.submit',
                'hrm.timesheets.manage',
                'hrm.documents.download',
                'projects.view',
            ],
            'Supervisor' => [
                'dashboard.view',
                'ngo.modules.view',
                'hrm.view',
                'hrm.leave.request',
                'hrm.leave.supervisor-approve',
                'hrm.attendance.manage',
                'hrm.timesheets.submit',
                'hrm.timesheets.manage',
                'advance.view',
                'advance.supervisor-approve',
                'projects.view',
            ],
            'Employee' => [
                'employee.portal',
                'hrm.view',
                'hrm.leave.request',
                'hrm.timesheets.submit',
                'payroll.payslip.view-own',
                'advance.request',
                'advance.upload-evidence',
            ],
            'Finance Manager' => [
                'dashboard.view',
                'ngo.modules.view',
                'payroll.view',
                'payroll.manage',
                'payroll.process',
                'payroll.approve',
                'payroll.payslip.view-own',
                'advance.view',
                'advance.request',
                'advance.upload-evidence',
                'advance.pay',
                'advance.retire',
                'projects.view',
            ],
        ];

        foreach ($permissions as $role => $rolePermissions) {
            DB::table('role_permissions')
                ->where('role', $role)
                ->whereNotIn('permission', $rolePermissions)
                ->delete();

            foreach ($rolePermissions as $permission) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role' => $role, 'permission' => $permission],
                    ['updated_at' => now(), 'created_at' => now()]
                );
            }
        }
    }
}
