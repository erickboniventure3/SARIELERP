<?php

namespace Database\Seeders;

use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\AdvancePolicy;
use App\Models\HRM\AdvanceRequest;
use App\Models\HRM\CompanyHoliday;
use App\Models\HRM\Contract;
use App\Models\HRM\Department;
use App\Models\HRM\DutyStation;
use App\Models\HRM\Employee;
use App\Models\HRM\EmployeeDocument;
use App\Models\HRM\EmploymentDetail;
use App\Models\HRM\HrAuditLog;
use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\LeaveType;
use App\Models\HRM\PayrollAllowance;
use App\Models\HRM\PayrollApproval;
use App\Models\HRM\PayrollDeduction;
use App\Models\HRM\PayrollItem;
use App\Models\HRM\PayrollPeriod;
use App\Models\HRM\PayrollRun;
use App\Models\HRM\PayrollStatutoryItem;
use App\Models\HRM\Payslip;
use App\Models\HRM\Position;
use App\Models\HRM\SalaryGrade;
use App\Models\HRM\SalaryStructure;
use App\Models\HRM\Timesheet;
use App\Models\HRM\TimesheetEntry;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $organizationId = 1;
            $today = CarbonImmutable::today();
            $year = (int) $today->format('Y');

            $this->seedOrganizations();
            $users = $this->seedUsers($organizationId);
            $departments = $this->seedDepartments($organizationId);
            $stations = $this->seedDutyStations($organizationId);
            $positions = $this->seedPositions($organizationId, $departments);
            $employees = $this->seedEmployees($organizationId, $departments, $positions, $stations);

            $leaveTypes = $this->seedConfiguration($organizationId, $today);
            $this->seedEmploymentProfiles($organizationId, $employees);
            $this->seedLeave($organizationId, $employees, $leaveTypes, $users, $today, $year);
            $this->seedAttendance($organizationId, $employees, $today);
            $this->seedTimesheets($organizationId, $employees, $users, $today);
            $this->seedContracts($organizationId, $employees, $today);
            $this->seedDocuments($organizationId, $employees, $users, $today);
            $this->seedPayroll($organizationId, $employees, $users, $today);
            $this->seedAdvances($organizationId, $employees, $users, $today);
            $this->seedAuditTrail($organizationId, $employees, $users, $today);
        });
    }

    private function seedUsers(int $organizationId): array
    {
        $accounts = [
            'super_admin' => ['name' => 'Platform Super Admin', 'email' => 'superadmin@sarielerp.test', 'role' => 'Super Admin'],
            'ngo_admin' => ['name' => 'Mariam NGO Admin', 'email' => 'admin@sarielerp.test', 'role' => 'NGO Admin'],
            'hr' => ['name' => 'Grace Nyerere', 'email' => 'hr@sarielerp.test', 'role' => 'HR Admin'],
            'supervisor' => ['name' => 'Asha Mtenzi', 'email' => 'supervisor@sarielerp.test', 'role' => 'Supervisor'],
            'employee' => ['name' => 'John Mwinyi', 'email' => 'employee@sarielerp.test', 'role' => 'Employee'],
            'finance' => ['name' => 'Neema Komba', 'email' => 'finance@sarielerp.test', 'role' => 'Finance Manager'],
        ];

        foreach ($accounts as $key => $account) {
            $accounts[$key] = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'organization_id' => $organizationId,
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => 'password',
                ]
            );
        }

        return $accounts;
    }

    private function seedOrganizations(): void
    {
        Organization::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Sariel Demo NGO',
                'slug' => 'sariel-demo-ngo',
                'contact_email' => 'admin@sarielerp.test',
                'phone' => '+255 713 000 100',
                'plan' => 'Premium',
                'subscription_status' => 'Active',
                'billing_status' => 'Current',
                'subscription_ends_at' => now()->addYear()->toDateString(),
            ]
        );

        Organization::updateOrCreate(
            ['slug' => 'lake-zone-health-initiative'],
            [
                'name' => 'Lake Zone Health Initiative',
                'contact_email' => 'ops@lakezone.test',
                'phone' => '+255 713 000 200',
                'plan' => 'Free Trial',
                'subscription_status' => 'Trial',
                'billing_status' => 'Current',
                'subscription_ends_at' => now()->addDays(30)->toDateString(),
            ]
        );
    }

    private function seedDepartments(int $organizationId): array
    {
        $departments = [
            'programs' => ['name' => 'Programs', 'code' => 'PRG', 'description' => 'Programme delivery and grants implementation.'],
            'finance' => ['name' => 'Finance', 'code' => 'FIN', 'description' => 'Accounting, payroll, and donor financial reporting.'],
            'hr' => ['name' => 'Human Resources', 'code' => 'HR', 'description' => 'People operations, compliance, and staff welfare.'],
            'operations' => ['name' => 'Operations', 'code' => 'OPS', 'description' => 'Procurement, logistics, and administration.'],
            'me' => ['name' => 'Monitoring & Evaluation', 'code' => 'MEL', 'description' => 'Results tracking, learning, and reporting.'],
        ];

        foreach ($departments as $key => $department) {
            $departments[$key] = Department::updateOrCreate(
                ['organization_id' => $organizationId, 'name' => $department['name']],
                ['code' => $department['code'], 'description' => $department['description']]
            );
        }

        return $departments;
    }

    private function seedDutyStations(int $organizationId): array
    {
        $stations = [
            'dar' => ['name' => 'Dar es Salaam Office', 'location' => 'Dar es Salaam'],
            'dodoma' => ['name' => 'Dodoma Field Office', 'location' => 'Dodoma'],
            'mwanza' => ['name' => 'Mwanza Field Office', 'location' => 'Mwanza'],
        ];

        foreach ($stations as $key => $station) {
            $stations[$key] = DutyStation::updateOrCreate(
                ['organization_id' => $organizationId, 'name' => $station['name']],
                ['location' => $station['location']]
            );
        }

        return $stations;
    }

    private function seedPositions(int $organizationId, array $departments): array
    {
        $positions = [
            'hr_manager' => [$departments['hr']->id, 'HR Manager', 'G7'],
            'program_manager' => [$departments['programs']->id, 'Program Manager', 'G8'],
            'field_officer' => [$departments['programs']->id, 'Field Officer', 'G5'],
            'finance_manager' => [$departments['finance']->id, 'Finance Manager', 'G8'],
            'accountant' => [$departments['finance']->id, 'Accountant', 'G6'],
            'me_officer' => [$departments['me']->id, 'M&E Officer', 'G6'],
        ];

        foreach ($positions as $key => [$departmentId, $title, $grade]) {
            $positions[$key] = Position::updateOrCreate(
                ['organization_id' => $organizationId, 'department_id' => $departmentId, 'title' => $title],
                ['grade' => $grade, 'description' => $title.' role for the demo NGO structure.']
            );
        }

        return $positions;
    }

    private function seedEmployees(int $organizationId, array $departments, array $positions, array $stations): array
    {
        $employees = [
            'grace' => [
                'code' => 'SERP-001', 'name' => 'Grace Nyerere', 'gender' => 'Female',
                'department' => 'hr', 'position' => 'hr_manager', 'station' => 'dar',
                'email' => 'hr@sarielerp.test', 'phone' => '+255 713 000 101',
            ],
            'asha' => [
                'code' => 'SERP-002', 'name' => 'Asha Mtenzi', 'gender' => 'Female',
                'department' => 'programs', 'position' => 'program_manager', 'station' => 'dar',
                'email' => 'supervisor@sarielerp.test', 'phone' => '+255 713 000 102',
            ],
            'john' => [
                'code' => 'SERP-003', 'name' => 'John Mwinyi', 'gender' => 'Male',
                'department' => 'programs', 'position' => 'field_officer', 'station' => 'dodoma',
                'email' => 'employee@sarielerp.test', 'phone' => '+255 713 000 103',
                'supervisor' => 'asha',
            ],
            'neema' => [
                'code' => 'SERP-004', 'name' => 'Neema Komba', 'gender' => 'Female',
                'department' => 'finance', 'position' => 'finance_manager', 'station' => 'dar',
                'email' => 'finance@sarielerp.test', 'phone' => '+255 713 000 104',
            ],
            'peter' => [
                'code' => 'SERP-005', 'name' => 'Peter Lema', 'gender' => 'Male',
                'department' => 'me', 'position' => 'me_officer', 'station' => 'mwanza',
                'email' => 'peter@sarielerp.test', 'phone' => '+255 713 000 105',
                'supervisor' => 'asha',
            ],
        ];

        $supervisors = collect($employees)
            ->mapWithKeys(fn (array $employee, string $key) => [$key => $employee['supervisor'] ?? null])
            ->filter()
            ->all();

        foreach ($employees as $key => $employee) {
            $employees[$key] = Employee::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_code' => $employee['code']],
                [
                    'department_id' => $departments[$employee['department']]->id,
                    'position_id' => $positions[$employee['position']]->id,
                    'duty_station_id' => $stations[$employee['station']]->id,
                    'full_name' => $employee['name'],
                    'gender' => $employee['gender'],
                    'date_of_birth' => now()->subYears(32 + (int) substr($employee['code'], -1))->subMonths((int) substr($employee['code'], -1))->toDateString(),
                    'phone' => $employee['phone'],
                    'email' => $employee['email'],
                    'address' => $stations[$employee['station']]->location,
                    'emergency_contact' => '+255 754 900 000',
                    'national_id_passport' => 'NIDA-'.substr($employee['code'], -3).'-2026',
                    'employment_status' => 'Active',
                ]
            );
        }

        foreach ($supervisors as $employeeKey => $supervisorKey) {
            $employees[$employeeKey]->update(['supervisor_id' => $employees[$supervisorKey]->id]);
        }

        return $employees;
    }

    private function seedConfiguration(int $organizationId, CarbonImmutable $today): array
    {
        $grades = [
            ['G5', 'Officer', 1200000, 2200000],
            ['G6', 'Senior Officer', 2200000, 3200000],
            ['G7', 'Manager', 3200000, 4800000],
            ['G8', 'Senior Manager', 4800000, 6500000],
        ];

        foreach ($grades as [$code, $name, $minimum, $maximum]) {
            SalaryGrade::updateOrCreate(
                ['organization_id' => $organizationId, 'code' => $code],
                [
                    'name' => $name,
                    'minimum_salary' => $minimum,
                    'maximum_salary' => $maximum,
                    'currency' => 'TZS',
                    'description' => $name.' salary band used for HR and payroll demos.',
                ]
            );
        }

        $holidays = [
            ['New Year', $today->setMonth(1)->setDay(1), true, 'Public holiday.'],
            ['Saba Saba', $today->setMonth(7)->setDay(7), true, 'Public holiday.'],
            ['Nyerere Day', $today->setMonth(10)->setDay(14), true, 'Public holiday.'],
            ['Christmas Day', $today->setMonth(12)->setDay(25), true, 'Public holiday.'],
            ['Annual NGO Strategy Day', $today->addDays(20), false, 'Organization-wide planning day.'],
        ];

        foreach ($holidays as [$name, $date, $recurring, $description]) {
            CompanyHoliday::updateOrCreate(
                ['organization_id' => $organizationId, 'holiday_date' => $date->toDateString(), 'name' => $name],
                ['is_recurring' => $recurring, 'description' => $description]
            );
        }

        $leaveTypes = [
            'annual' => ['Annual Leave', 21],
            'sick' => ['Sick Leave', 10],
            'maternity' => ['Maternity Leave', 84],
            'paternity' => ['Paternity Leave', 7],
            'compassionate' => ['Compassionate Leave', 5],
        ];

        foreach ($leaveTypes as $key => [$name, $days]) {
            $leaveTypes[$key] = LeaveType::updateOrCreate(
                ['organization_id' => $organizationId, 'name' => $name],
                ['default_days' => $days]
            );
        }

        return $leaveTypes;
    }

    private function seedEmploymentProfiles(int $organizationId, array $employees): void
    {
        $profiles = [
            'grace' => ['Full-time', 'G7', 'Core Operations', 'Unrestricted'],
            'asha' => ['Full-time', 'G8', 'Girls Education Project', 'UNICEF'],
            'john' => ['Full-time', 'G5', 'Community Outreach Project', 'EU'],
            'neema' => ['Full-time', 'G8', 'Core Operations', 'Unrestricted'],
            'peter' => ['Consultant', 'G6', 'Health Systems Project', 'Global Fund'],
        ];

        foreach ($profiles as $key => [$type, $grade, $project, $donor]) {
            EmploymentDetail::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id],
                [
                    'employment_type' => $type,
                    'start_date' => now()->subMonths(18)->addMonths(array_search($key, array_keys($profiles)))->toDateString(),
                    'probation_end_date' => now()->subMonths(15)->toDateString(),
                    'contract_type' => $type === 'Consultant' ? 'Fixed Deliverables' : 'Fixed-term',
                    'salary_grade' => $grade,
                    'project_assigned' => $project,
                    'donor_assigned' => $donor,
                ]
            );
        }
    }

    private function seedLeave(int $organizationId, array $employees, array $leaveTypes, array $users, CarbonImmutable $today, int $year): void
    {
        foreach ($employees as $employee) {
            foreach ($leaveTypes as $key => $leaveType) {
                LeaveBalance::updateOrCreate(
                    [
                        'organization_id' => $organizationId,
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'year' => $year,
                    ],
                    [
                        'allocated_days' => $leaveType->default_days,
                        'used_days' => $key === 'annual' ? 4 : 0,
                    ]
                );
            }
        }

        $requests = [
            ['john', 'annual', $today->next('Monday'), 3, 'Field recovery after outreach travel.', 'Supervisor Approved'],
            ['peter', 'sick', $today->subDays(2), 2, 'Medical appointment and recovery.', 'Approved'],
            ['asha', 'annual', $today->addWeeks(2)->next('Wednesday'), 2, 'Family commitment.', 'Submitted'],
            ['neema', 'compassionate', $today->subWeeks(3)->next('Tuesday'), 1, 'Family support.', 'Rejected'],
        ];

        foreach ($requests as [$employeeKey, $leaveKey, $start, $days, $reason, $status]) {
            $end = $start->addDays($days - 1);
            LeaveRequest::updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'employee_id' => $employees[$employeeKey]->id,
                    'leave_type_id' => $leaveTypes[$leaveKey]->id,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ],
                [
                    'supervisor_id' => $employees[$employeeKey]->supervisor_id ?: $employees['grace']->id,
                    'days_requested' => $days,
                    'reason' => $reason,
                    'status' => $status,
                    'supervisor_reviewed_by' => in_array($status, ['Supervisor Approved', 'Approved'], true) ? $users['supervisor']->id : null,
                    'supervisor_reviewed_at' => in_array($status, ['Supervisor Approved', 'Approved'], true) ? now()->subDay() : null,
                    'supervisor_comment' => in_array($status, ['Supervisor Approved', 'Approved'], true) ? 'Reviewed and supported.' : null,
                    'approved_at' => $status === 'Approved' ? now()->subHours(5) : null,
                    'final_approved_by' => $status === 'Approved' ? $users['hr']->id : null,
                    'final_approval_comment' => $status === 'Approved' ? 'Approved for the demo calendar.' : null,
                    'rejection_reason' => $status === 'Rejected' ? 'Dates conflict with payroll close week.' : null,
                ]
            );
        }
    }

    private function seedAttendance(int $organizationId, array $employees, CarbonImmutable $today): void
    {
        $dates = [$today->subDays(1), $today, $today->addDays(1)];

        foreach ($employees as $key => $employee) {
            foreach ($dates as $date) {
                $status = match ($key) {
                    'john' => $date->isSameDay($today) ? 'Field Work' : 'Present',
                    'peter' => $date->isSameDay($today) ? 'On Leave' : 'Present',
                    'neema' => $date->isSameDay($today->subDays(1)) ? 'Late' : 'Present',
                    default => 'Present',
                };

                AttendanceRecord::updateOrCreate(
                    ['organization_id' => $organizationId, 'employee_id' => $employee->id, 'attendance_date' => $date->toDateString()],
                    [
                        'clock_in' => $status === 'On Leave' ? null : '08:0'.(($employee->id % 4) + 1).':00',
                        'clock_out' => $status === 'On Leave' ? null : '17:0'.(($employee->id % 3) + 1).':00',
                        'status' => $status,
                        'notes' => $status === 'Field Work' ? 'Community mobilization in Dodoma.' : null,
                    ]
                );
            }
        }
    }

    private function seedTimesheets(int $organizationId, array $employees, array $users, CarbonImmutable $today): void
    {
        $periodStart = $today->startOfWeek();
        $periodEnd = $periodStart->addDays(6);
        $demoEntries = [
            'john' => [
                ['Community Outreach Project', 'Household registration', [4, 5, 6, 5, 4, 0, 0]],
                ['Community Outreach Project', 'Youth club facilitation', [3, 2, 1, 3, 2, 0, 0]],
            ],
            'peter' => [
                ['Health Systems Project', 'Baseline data cleaning', [6, 6, 4, 0, 0, 0, 0]],
                ['Health Systems Project', 'Indicator review meeting', [2, 2, 4, 0, 0, 0, 0]],
            ],
            'asha' => [
                ['Girls Education Project', 'Donor reporting', [5, 6, 5, 4, 4, 0, 0]],
                ['Core Operations', 'Team supervision', [3, 2, 3, 4, 4, 0, 0]],
            ],
        ];

        foreach ($demoEntries as $employeeKey => $rows) {
            $timesheet = Timesheet::updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'employee_id' => $employees[$employeeKey]->id,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                ],
                [
                    'status' => $employeeKey === 'john' ? 'Submitted' : 'Approved',
                    'approved_by' => $employeeKey === 'john' ? null : $users['supervisor']->id,
                    'approved_at' => $employeeKey === 'john' ? null : now()->subHours(3),
                ]
            );

            $timesheet->entries()->delete();

            foreach ($rows as [$project, $activity, $hoursByDay]) {
                foreach ($hoursByDay as $offset => $hours) {
                    if ($hours <= 0) {
                        continue;
                    }

                    TimesheetEntry::create([
                        'timesheet_id' => $timesheet->id,
                        'work_date' => $periodStart->addDays($offset)->toDateString(),
                        'project' => $project,
                        'activity' => $activity,
                        'hours_worked' => $hours,
                    ]);
                }
            }
        }
    }

    private function seedContracts(int $organizationId, array $employees, CarbonImmutable $today): void
    {
        foreach ($employees as $key => $employee) {
            $end = match ($key) {
                'peter' => $today->addDays(21),
                'john' => $today->addMonths(2),
                default => $today->addMonths(9),
            };

            Contract::updateOrCreate(
                [
                    'organization_id' => $organizationId,
                    'employee_id' => $employee->id,
                    'start_date' => $today->subMonths(9)->toDateString(),
                    'end_date' => $end->toDateString(),
                ],
                [
                    'status' => 'Active',
                    'signed_contract_path' => 'demo-documents/'.strtolower($employee->employee_code).'-signed-contract.pdf',
                    'renewal_reminder_at' => $end->subDays(30)->toDateString(),
                ]
            );
        }
    }

    private function seedDocuments(int $organizationId, array $employees, array $users, CarbonImmutable $today): void
    {
        Storage::disk('public')->put('demo-documents/readme.txt', 'Demo employee document storage for SarielERP.');

        foreach ($employees as $key => $employee) {
            $path = 'demo-documents/'.strtolower($employee->employee_code).'-signed-contract.pdf';
            Storage::disk('public')->put($path, "%PDF-1.4\n% Demo contract for {$employee->full_name}\n");

            $documents = [
                ['Contract', 'Signed Employment Contract', $path, $today->addMonths($key === 'peter' ? 1 : 10)],
                ['Identity', 'National ID Copy', 'demo-documents/'.strtolower($employee->employee_code).'-id.pdf', null],
                ['Compliance', 'Police Clearance Certificate', 'demo-documents/'.strtolower($employee->employee_code).'-clearance.pdf', $today->addDays($key === 'john' ? 18 : 180)],
            ];

            foreach ($documents as [$type, $title, $filePath, $expiresAt]) {
                Storage::disk('public')->put($filePath, "%PDF-1.4\n% Demo {$title} for {$employee->full_name}\n");

                EmployeeDocument::updateOrCreate(
                    [
                        'organization_id' => $organizationId,
                        'employee_id' => $employee->id,
                        'document_type' => $type,
                        'title' => $title,
                    ],
                    [
                        'file_path' => $filePath,
                        'mime_type' => 'application/pdf',
                        'file_size' => Storage::disk('public')->size($filePath),
                        'expires_at' => $expiresAt?->toDateString(),
                        'uploaded_by' => $users['hr']->id,
                    ]
                );
            }
        }
    }

    private function seedPayroll(int $organizationId, array $employees, array $users, CarbonImmutable $today): void
    {
        $salaries = [
            'grace' => [3800000, 'G7'], 'asha' => [5200000, 'G8'], 'john' => [1750000, 'G5'],
            'neema' => [5400000, 'G8'], 'peter' => [2600000, 'G6'],
        ];

        foreach ([
            ['PAYE Estimate', 'Deduction', 'Percent of Gross', null, 12],
            ['Employee Social Security', 'Deduction', 'Percent of Basic', null, 10],
            ['Employer Social Security', 'Employer Contribution', 'Percent of Basic', null, 10],
            ['Field Hardship Allowance', 'Allowance', 'Fixed Amount', 150000, null],
        ] as [$name, $type, $calculationType, $amount, $rate]) {
            PayrollStatutoryItem::updateOrCreate(
                ['organization_id' => $organizationId, 'name' => $name],
                [
                    'type' => $type,
                    'calculation_type' => $calculationType,
                    'amount' => $amount,
                    'rate' => $rate,
                    'is_active' => true,
                ]
            );
        }

        foreach ($salaries as $key => [$salary, $grade]) {
            SalaryStructure::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id],
                [
                    'basic_salary' => $salary,
                    'salary_grade' => $grade,
                    'payment_frequency' => 'Monthly',
                    'bank_name' => 'NMB Bank',
                    'bank_account_number' => '0222'.str_pad((string) $employees[$key]->id, 8, '0', STR_PAD_LEFT),
                    'tax_identification_number' => 'TIN'.str_pad((string) $employees[$key]->id, 7, '0', STR_PAD_LEFT),
                    'social_security_number' => 'NSSF'.str_pad((string) $employees[$key]->id, 7, '0', STR_PAD_LEFT),
                    'is_active' => true,
                ]
            );

            PayrollAllowance::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id, 'payroll_item_id' => null, 'name' => 'Communication Allowance'],
                ['type' => 'Communication', 'amount' => 120000, 'is_recurring' => true]
            );
            PayrollAllowance::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id, 'payroll_item_id' => null, 'name' => 'Transport Allowance'],
                ['type' => 'Transport', 'amount' => $key === 'john' ? 180000 : 250000, 'is_recurring' => true]
            );
            PayrollDeduction::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id, 'payroll_item_id' => null, 'name' => 'Social Security'],
                ['type' => 'Social Security', 'amount' => round($salary * 0.1), 'is_recurring' => true]
            );
            PayrollDeduction::updateOrCreate(
                ['organization_id' => $organizationId, 'employee_id' => $employees[$key]->id, 'payroll_item_id' => null, 'name' => 'PAYE'],
                ['type' => 'PAYE', 'amount' => round($salary * 0.12), 'is_recurring' => true]
            );
        }

        $period = PayrollPeriod::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'period_start' => $today->startOfMonth()->toDateString(),
                'period_end' => $today->endOfMonth()->toDateString(),
            ],
            ['name' => $today->format('F Y'), 'status' => 'Open']
        );

        $run = PayrollRun::updateOrCreate(
            ['organization_id' => $organizationId, 'payroll_period_id' => $period->id],
            ['status' => 'Reviewed', 'created_by' => $users['finance']->id]
        );

        $grossTotal = 0;
        $deductionTotal = 0;

        foreach ($salaries as $key => [$salary]) {
            $allowances = $key === 'john' ? 300000 : 370000;
            $deductions = round($salary * 0.22);
            $employerContributions = round($salary * 0.1);
            $gross = $salary + $allowances;
            $net = $gross - $deductions;

            $item = PayrollItem::updateOrCreate(
                ['organization_id' => $organizationId, 'payroll_run_id' => $run->id, 'employee_id' => $employees[$key]->id],
                [
                    'basic_salary' => $salary,
                    'total_allowances' => $allowances,
                    'total_deductions' => $deductions,
                    'total_employer_contributions' => $employerContributions,
                    'gross_salary' => $gross,
                    'net_salary' => $net,
                ]
            );

            Payslip::updateOrCreate(
                ['organization_id' => $organizationId, 'payslip_number' => 'PS-'.$today->format('Ym').'-'.$employees[$key]->employee_code],
                [
                    'payroll_item_id' => $item->id,
                    'employee_id' => $employees[$key]->id,
                    'pdf_path' => 'demo-documents/payslip-'.$employees[$key]->employee_code.'.pdf',
                    'generated_at' => now()->subDay(),
                ]
            );

            $grossTotal += $gross;
            $deductionTotal += $deductions;
        }

        $run->update([
            'gross_total' => $grossTotal,
            'deduction_total' => $deductionTotal,
            'net_total' => $grossTotal - $deductionTotal,
        ]);

        PayrollApproval::updateOrCreate(
            ['organization_id' => $organizationId, 'payroll_run_id' => $run->id, 'approver_id' => $users['finance']->id],
            ['status' => 'Reviewed', 'comments' => 'Demo payroll reviewed by Finance.', 'approved_at' => now()->subHours(4)]
        );
        PayrollApproval::updateOrCreate(
            ['organization_id' => $organizationId, 'payroll_run_id' => $run->id, 'approver_id' => $users['hr']->id],
            ['status' => 'Approved', 'comments' => 'Demo payroll approved by HR.', 'approved_at' => now()->subHours(2)]
        );
    }

    private function seedAdvances(int $organizationId, array $employees, array $users, CarbonImmutable $today): void
    {
        AdvancePolicy::forOrganization($organizationId)->update([
            'categories' => ['Travel', 'Workshop', 'Procurement', 'Per Diem', 'Emergency', 'Other'],
            'maximum_amount' => 5000000,
            'default_retirement_days' => 14,
            'require_project' => false,
            'block_when_overdue' => true,
            'require_evidence_for_retirement' => true,
        ]);

        $advances = [
            [
                'employee' => 'john',
                'request_number' => 'ADV-'.$today->format('Y').'-0001',
                'purpose' => 'Dodoma field supervision travel',
                'category' => 'Travel',
                'project' => 'Youth Livelihoods Grant',
                'amount_requested' => 850000,
                'amount_approved' => 0,
                'amount_retired' => 0,
                'requested_date' => $today->subDays(2),
                'needed_by' => $today->addDays(3),
                'retirement_due_date' => null,
                'status' => 'Submitted',
                'submitted_at' => now()->subDays(2),
                'supervisor_reviewed_at' => null,
                'approved_at' => null,
                'paid_at' => null,
                'retired_at' => null,
                'notes' => 'Transport, meals, and field coordination costs.',
                'supervisor_comment' => null,
                'finance_comment' => null,
                'retirement_notes' => null,
            ],
            [
                'employee' => 'peter',
                'request_number' => 'ADV-'.$today->format('Y').'-0002',
                'purpose' => 'Mwanza monitoring visit',
                'category' => 'Travel',
                'project' => 'Health Systems Strengthening',
                'amount_requested' => 1200000,
                'amount_approved' => 1100000,
                'amount_retired' => 650000,
                'requested_date' => $today->subDays(10),
                'needed_by' => $today->subDays(7),
                'retirement_due_date' => $today->addDays(4),
                'status' => 'Partially Retired',
                'submitted_at' => now()->subDays(10),
                'supervisor_reviewed_at' => now()->subDays(9)->subHours(4),
                'approved_at' => now()->subDays(9),
                'paid_at' => now()->subDays(8),
                'retired_at' => null,
                'notes' => 'Field data collection and partner review meeting.',
                'supervisor_comment' => 'Recommended for monitoring visit deliverables.',
                'finance_comment' => null,
                'retirement_notes' => 'Initial receipts submitted; accommodation receipt pending.',
            ],
            [
                'employee' => 'asha',
                'request_number' => 'ADV-'.$today->format('Y').'-0003',
                'purpose' => 'Workshop facilitation advance',
                'category' => 'Workshop',
                'project' => 'Community Resilience Program',
                'amount_requested' => 1800000,
                'amount_approved' => 1800000,
                'amount_retired' => 1800000,
                'requested_date' => $today->subDays(21),
                'needed_by' => $today->subDays(18),
                'retirement_due_date' => $today->subDays(4),
                'status' => 'Retired',
                'submitted_at' => now()->subDays(21),
                'supervisor_reviewed_at' => now()->subDays(20)->subHours(5),
                'approved_at' => now()->subDays(20),
                'paid_at' => now()->subDays(19),
                'retired_at' => now()->subDays(5),
                'notes' => 'Venue, refreshments, participant reimbursement, and materials.',
                'supervisor_comment' => 'Workshop approved in the quarterly workplan.',
                'finance_comment' => null,
                'retirement_notes' => 'All receipts verified and filed.',
            ],
        ];

        foreach ($advances as $advance) {
            $advanceRequest = AdvanceRequest::updateOrCreate(
                ['organization_id' => $organizationId, 'request_number' => $advance['request_number']],
                [
                    'employee_id' => $employees[$advance['employee']]->id,
                    'requested_by' => $users['finance']->id,
                    'supervisor_reviewed_by' => $advance['supervisor_reviewed_at'] ? $users['supervisor']->id : null,
                    'approved_by' => $advance['approved_at'] ? $users['supervisor']->id : null,
                    'purpose' => $advance['purpose'],
                    'category' => $advance['category'],
                    'project' => $advance['project'],
                    'amount_requested' => $advance['amount_requested'],
                    'amount_approved' => $advance['amount_approved'],
                    'amount_retired' => $advance['amount_retired'],
                    'currency' => 'TZS',
                    'requested_date' => $advance['requested_date']->toDateString(),
                    'needed_by' => $advance['needed_by']->toDateString(),
                    'retirement_due_date' => $advance['retirement_due_date']?->toDateString(),
                    'status' => $advance['status'],
                    'submitted_at' => $advance['submitted_at'],
                    'supervisor_reviewed_at' => $advance['supervisor_reviewed_at'],
                    'approved_at' => $advance['approved_at'],
                    'paid_at' => $advance['paid_at'],
                    'retired_at' => $advance['retired_at'],
                    'notes' => $advance['notes'],
                    'supervisor_comment' => $advance['supervisor_comment'],
                    'finance_comment' => $advance['finance_comment'],
                    'retirement_notes' => $advance['retirement_notes'],
                ]
            );

            if ($advance['amount_retired'] > 0) {
                $path = 'advance-documents/'.$advanceRequest->id.'/retirement-evidence.txt';
                Storage::disk('public')->put($path, "Demo retirement evidence for {$advance['request_number']}\n");

                $advanceRequest->documents()->updateOrCreate(
                    ['organization_id' => $organizationId, 'title' => 'Retirement Evidence'],
                    [
                        'document_type' => 'Receipt',
                        'file_path' => $path,
                        'mime_type' => 'text/plain',
                        'file_size' => Storage::disk('public')->size($path),
                        'uploaded_by' => $users['finance']->id,
                    ]
                );
            }
        }
    }

    private function seedAuditTrail(int $organizationId, array $employees, array $users, CarbonImmutable $today): void
    {
        $events = [
            ['leave.submitted', $employees['john']->id, ['status' => 'Supervisor Approved', 'date' => $today->toDateString()]],
            ['timesheet.approved', $employees['asha']->id, ['period' => $today->startOfWeek()->toDateString()]],
            ['payroll.reviewed', null, ['period' => $today->format('F Y')]],
        ];

        foreach ($events as [$action, $auditableId, $metadata]) {
            HrAuditLog::updateOrCreate(
                ['organization_id' => $organizationId, 'action' => $action, 'auditable_id' => $auditableId],
                [
                    'user_id' => $users['hr']->id,
                    'auditable_type' => $auditableId ? Employee::class : PayrollRun::class,
                    'metadata' => $metadata,
                ]
            );
        }
    }
}
