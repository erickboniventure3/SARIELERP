<?php

namespace Database\Seeders;

use App\Models\HRM\Department;
use App\Models\HRM\DutyStation;
use App\Models\HRM\Employee;
use App\Models\HRM\LeaveType;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollPeriod;
use App\Models\HRM\Position;
use App\Models\HRM\SalaryStructure;
use Illuminate\Database\Seeder;

class HrmSeeder extends Seeder
{
    public function run(): void
    {
        $organizationId = 1;

        $programs = Department::firstOrCreate(['organization_id' => $organizationId, 'name' => 'Programs'], ['code' => 'PRG']);
        $finance = Department::firstOrCreate(['organization_id' => $organizationId, 'name' => 'Finance'], ['code' => 'FIN']);

        $programManager = Position::firstOrCreate(['organization_id' => $organizationId, 'department_id' => $programs->id, 'title' => 'Program Manager']);
        $accountant = Position::firstOrCreate(['organization_id' => $organizationId, 'department_id' => $finance->id, 'title' => 'Accountant']);

        $station = DutyStation::firstOrCreate(['organization_id' => $organizationId, 'name' => 'Dar es Salaam Office'], ['location' => 'Dar es Salaam']);

        $asha = Employee::firstOrCreate(
            ['organization_id' => $organizationId, 'employee_code' => 'SERP-001'],
            [
                'department_id' => $programs->id,
                'position_id' => $programManager->id,
                'duty_station_id' => $station->id,
                'full_name' => 'Asha Mtenzi',
                'gender' => 'Female',
                'email' => 'asha@example.org',
                'employment_status' => 'Active',
            ]
        );

        $john = Employee::firstOrCreate(
            ['organization_id' => $organizationId, 'employee_code' => 'SERP-002'],
            [
                'department_id' => $finance->id,
                'position_id' => $accountant->id,
                'duty_station_id' => $station->id,
                'supervisor_id' => $asha->id,
                'full_name' => 'John Mwinyi',
                'gender' => 'Male',
                'email' => 'john@example.org',
                'employment_status' => 'Active',
            ]
        );

        foreach (['Annual Leave' => 28, 'Sick Leave' => 14, 'Maternity Leave' => 84, 'Paternity Leave' => 7, 'Compassionate Leave' => 5] as $name => $days) {
            LeaveType::firstOrCreate(['organization_id' => $organizationId, 'name' => $name], ['default_days' => $days]);
        }

        SalaryStructure::firstOrCreate(['organization_id' => $organizationId, 'employee_id' => $asha->id], ['basic_salary' => 2500000, 'salary_grade' => 'G7', 'payment_frequency' => 'Monthly']);
        SalaryStructure::firstOrCreate(['organization_id' => $organizationId, 'employee_id' => $john->id], ['basic_salary' => 1800000, 'salary_grade' => 'G5', 'payment_frequency' => 'Monthly']);

        PayrollAllowance::firstOrCreate(['organization_id' => $organizationId, 'employee_id' => $asha->id, 'name' => 'Communication Allowance'], ['type' => 'Communication', 'amount' => 120000, 'is_recurring' => true]);
        PayrollDeduction::firstOrCreate(['organization_id' => $organizationId, 'employee_id' => $asha->id, 'name' => 'Social Security'], ['type' => 'Social Security', 'amount' => 250000, 'is_recurring' => true]);

        PayrollPeriod::firstOrCreate(
            ['organization_id' => $organizationId, 'period_start' => now()->startOfMonth()->toDateString(), 'period_end' => now()->endOfMonth()->toDateString()],
            ['name' => now()->format('F Y'), 'status' => 'Open']
        );
    }
}
