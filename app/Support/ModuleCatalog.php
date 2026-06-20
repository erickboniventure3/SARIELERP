<?php

namespace App\Support;

class ModuleCatalog
{
    public const HR = 'hr_management';
    public const LEAVE = 'leave_management';
    public const TIMESHEET = 'timesheet_management';
    public const PAYROLL = 'payroll';
    public const ADVANCE_RETIREMENT = 'advance_retirement';
    public const PROJECT = 'project_management';

    public static function current(): array
    {
        return [
            self::HR => [
                'name' => 'HR Management Module',
                'description' => 'Employees, structure, configuration, organization users, contracts, and employee documents.',
                'icon' => 'fas fa-users',
            ],
            self::LEAVE => [
                'name' => 'Leave Management Module',
                'description' => 'Leave requests, approvals, balances, and leave calendar.',
                'icon' => 'fas fa-calendar-alt',
            ],
            self::TIMESHEET => [
                'name' => 'Timesheet Management Module',
                'description' => 'Weekly timesheets, project/activity hours, attendance, and approvals.',
                'icon' => 'fas fa-clock',
            ],
            self::PAYROLL => [
                'name' => 'Payroll Module',
                'description' => 'Salary setup, payroll runs, approvals, reports, and payslips.',
                'icon' => 'fas fa-money-check-alt',
            ],
            self::ADVANCE_RETIREMENT => [
                'name' => 'Advance Request & Retirement Module',
                'description' => 'Staff advances, approval, settlement, and retirement workflow.',
                'icon' => 'fas fa-hand-holding-usd',
            ],
            self::PROJECT => [
                'name' => 'Project Management Module',
                'description' => 'Projects, donors, budgets, work plans, activities, M&E indicators, documents, and reports.',
                'icon' => 'fas fa-project-diagram',
            ],
        ];
    }
}
