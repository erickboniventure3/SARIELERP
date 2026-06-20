@extends('adminlte::page')

@section('title', 'Dashboard')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">HR & Payroll Dashboard</h1>
            <span class="text-muted">Today’s people operations, approvals, compliance, and payroll readiness</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            @if($activeModuleCodes->contains('leave_management') && Illuminate\Support\Facades\Gate::allows('hrm.view'))
                <a href="{{ route('hrm.leave-calendar.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-calendar-alt mr-1"></i> Absence Calendar
                </a>
            @endif
            @if($activeModuleCodes->contains('project_management') && Illuminate\Support\Facades\Gate::allows('projects.view'))
                <a href="{{ route('projects.index') }}" class="btn btn-outline-success btn-sm">
                    <i class="fas fa-project-diagram mr-1"></i> Projects
                </a>
            @endif
            @if($activeModuleCodes->contains('payroll') && Illuminate\Support\Facades\Gate::allows('payroll.process'))
                <a href="{{ route('payroll.runs.index') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-play-circle mr-1"></i> Payroll Runs
                </a>
            @endif
        </div>
    </div>
@stop

@section('content')
    @php
        $can = fn (string $ability) => Illuminate\Support\Facades\Gate::allows($ability);
        $moduleIsActive = fn (string $module) => $activeModuleCodes->contains($module);
        $canSeeLeaveStartingSoon = $moduleIsActive('leave_management') && ($can('hrm.manage') || $can('hrm.attendance.manage'));

        $workQueueCount = ($moduleIsActive('leave_management') && $can('hrm.leave.supervisor-approve') ? $pendingLeaveRequests->count() : 0)
            + ($moduleIsActive('leave_management') && $can('hrm.leave.approve') ? $finalApprovalLeaveRequests->count() : 0)
            + ($canSeeLeaveStartingSoon ? $leaveStartingSoon->count() : 0)
            + ($moduleIsActive('timesheet_management') && $can('hrm.timesheets.manage') ? $pendingTimesheets->count() : 0)
            + ($moduleIsActive('payroll') && $can('payroll.process') ? $openPayrollRuns->count() : 0)
            + ($moduleIsActive('advance_retirement') && $can('advance.view') ? $metrics['pendingAdvances'] : 0)
            + ($moduleIsActive('hr_management') && $can('hrm.manage') ? $expiringContracts->count() : 0)
            + ($moduleIsActive('hr_management') && $can('hrm.manage') ? $expiringDocuments->count() : 0)
            + ($moduleIsActive('payroll') && $can('payroll.manage') ? $salaryGradeAlerts->count() : 0)
            + ($moduleIsActive('hr_management') && $can('hrm.manage') ? $upcomingHolidays->count() : 0);

        $moduleCards = [
            [
                'title' => 'Platform',
                'subtitle' => 'Tenants, plans, subscriptions',
                'icon' => 'fas fa-globe',
                'theme' => 'dark',
                'metric' => $metrics['organizations'],
                'metricLabel' => 'organizations',
                'ability' => 'platform.manage',
                'url' => route('admin.organizations.index'),
                'actions' => [
                    ['label' => 'Organizations', 'url' => route('admin.organizations.index'), 'ability' => 'platform.manage'],
                    ['label' => 'Users', 'url' => route('admin.users.index'), 'ability' => 'users.manage'],
                ],
            ],
            [
                'title' => 'People',
                'subtitle' => 'Employees, contracts, documents',
                'icon' => 'fas fa-user-friends',
                'theme' => 'primary',
                'metric' => $metrics['activeEmployees'],
                'metricLabel' => 'active staff',
                'ability' => 'hrm.manage',
                'module' => 'hr_management',
                'url' => route('hrm.employees.index'),
                'actions' => [
                    ['label' => 'Employees', 'url' => route('hrm.employees.index'), 'ability' => 'hrm.manage', 'module' => 'hr_management'],
                    ['label' => 'Contracts', 'url' => route('hrm.contracts.index'), 'ability' => 'hrm.manage', 'module' => 'hr_management'],
                    ['label' => 'Documents', 'url' => route('hrm.documents.index'), 'ability' => 'hrm.manage', 'module' => 'hr_management'],
                ],
            ],
            [
                'title' => 'Leave & Time',
                'subtitle' => 'Absences, attendance, timesheets',
                'icon' => 'fas fa-calendar-check',
                'theme' => 'success',
                'metric' => $metrics['pendingLeave'] + $metrics['submittedTimesheets'],
                'metricLabel' => 'items pending',
                'ability' => 'hrm.view',
                'module' => 'leave_management',
                'url' => route('hrm.leave-requests.index'),
                'actions' => [
                    ['label' => 'Leave', 'url' => route('hrm.leave-requests.index'), 'ability' => 'hrm.leave.request', 'module' => 'leave_management'],
                    ['label' => 'Attendance', 'url' => route('hrm.attendance.index'), 'ability' => 'hrm.attendance.manage', 'module' => 'timesheet_management'],
                    ['label' => 'Timesheets', 'url' => route('hrm.timesheets.index'), 'ability' => 'hrm.timesheets.manage', 'module' => 'timesheet_management'],
                ],
            ],
            [
                'title' => 'Payroll',
                'subtitle' => 'Salary setup, runs, payslips',
                'icon' => 'fas fa-money-check-alt',
                'theme' => 'info',
                'metric' => $metrics['activeSalaries'],
                'metricLabel' => 'salary records',
                'ability' => 'payroll.payslip.view-own',
                'module' => 'payroll',
                'url' => route('payroll.runs.index'),
                'actions' => [
                    ['label' => 'Setup', 'url' => route('payroll.salary-setup.index'), 'ability' => 'payroll.manage', 'module' => 'payroll'],
                    ['label' => 'Runs', 'url' => route('payroll.runs.index'), 'ability' => 'payroll.process', 'module' => 'payroll'],
                    ['label' => 'Payslips', 'url' => route('payroll.payslips.index'), 'ability' => 'payroll.payslip.view-own', 'module' => 'payroll'],
                ],
            ],
            [
                'title' => 'Advance & Retirement',
                'subtitle' => 'Requests, payments, settlements',
                'icon' => 'fas fa-hand-holding-usd',
                'theme' => 'teal',
                'metric' => $metrics['pendingAdvances'],
                'metricLabel' => 'pending requests',
                'ability' => 'advance.view',
                'module' => 'advance_retirement',
                'url' => route('advance-retirement.index'),
                'actions' => [
                    ['label' => 'Requests', 'url' => route('advance-retirement.index'), 'ability' => 'advance.view', 'module' => 'advance_retirement'],
                    ['label' => 'Pending', 'url' => route('advance-retirement.index'), 'ability' => 'advance.view', 'module' => 'advance_retirement'],
                    ['label' => 'Retirement', 'url' => route('advance-retirement.index', ['status' => 'Partially Retired']), 'ability' => 'advance.view', 'module' => 'advance_retirement'],
                ],
            ],
            [
                'title' => 'Projects',
                'subtitle' => 'Donors, budgets, work plans',
                'icon' => 'fas fa-project-diagram',
                'theme' => 'success',
                'metric' => $metrics['activeProjects'],
                'metricLabel' => 'active projects',
                'ability' => 'projects.view',
                'module' => 'project_management',
                'url' => route('projects.index'),
                'actions' => [
                    ['label' => 'Dashboard', 'url' => route('projects.index'), 'ability' => 'projects.view', 'module' => 'project_management'],
                    ['label' => 'Budgets', 'url' => route('projects.index', ['section' => 'budgets']), 'ability' => 'projects.view', 'module' => 'project_management'],
                    ['label' => 'Activities', 'url' => route('projects.index', ['section' => 'activities']), 'ability' => 'projects.view', 'module' => 'project_management'],
                ],
            ],
            [
                'title' => 'Configuration',
                'subtitle' => 'Leave rules, holidays, grades',
                'icon' => 'fas fa-sliders-h',
                'theme' => 'warning',
                'metric' => $upcomingHolidays->count(),
                'metricLabel' => 'holidays soon',
                'ability' => 'hrm.manage',
                'module' => 'hr_management',
                'url' => route('hrm.configuration.index'),
                'actions' => [
                    ['label' => 'HR Config', 'url' => route('hrm.configuration.index'), 'ability' => 'hrm.manage', 'module' => 'hr_management'],
                    ['label' => 'Structure', 'url' => route('hrm.structure.index'), 'ability' => 'hrm.manage', 'module' => 'hr_management'],
                    ['label' => 'Users', 'url' => route('admin.users.index'), 'ability' => 'users.manage', 'module' => 'hr_management'],
                ],
            ],
        ];

        $moduleCards = collect($moduleCards)
            ->filter(fn ($card) => Illuminate\Support\Facades\Gate::allows($card['ability'])
                && (empty($card['module']) || $moduleIsActive($card['module'])))
            ->map(function ($card) use ($moduleIsActive) {
                $card['actions'] = collect($card['actions'])
                    ->filter(fn ($action) => Illuminate\Support\Facades\Gate::allows($action['ability'])
                        && (empty($action['module']) || $moduleIsActive($action['module'])))
                    ->values()
                    ->all();

                return $card;
            })
            ->values();
    @endphp

    @push('css')
        <style>
            .dashboard-hero {
                background: #ffffff;
                border: 1px solid rgba(0, 0, 0, .08);
                border-radius: 14px;
                box-shadow: 0 18px 45px rgba(22, 45, 82, .06);
                margin-bottom: 1.4rem;
                overflow: hidden;
            }

            .dashboard-hero__body {
                display: flex;
                gap: 1.5rem;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                padding: 1.75rem;
            }

            .dashboard-hero__summary {
                max-width: 66%;
            }

            .dashboard-hero__summary h4 {
                font-size: 1.5rem;
                margin-bottom: .5rem;
            }

            .dashboard-hero__metric {
                min-width: 150px;
                text-align: right;
            }

            .dashboard-hero__metric .h2 {
                font-size: 2.5rem;
                letter-spacing: -.03em;
            }

            .dashboard-hero__metric .small {
                opacity: .7;
            }

            .dashboard-hero .text-muted {
                opacity: .78;
            }

            .module-card {
                height: 100%;
                border: 1px solid rgba(0, 0, 0, .08);
                border-radius: 16px;
            }

            .module-card .card-body {
                display: flex;
                flex-direction: column;
                gap: 1.1rem;
                min-height: 220px;
            }

            .module-card__top {
                align-items: flex-start;
                display: flex;
                gap: .75rem;
                justify-content: space-between;
            }

            .module-icon {
                align-items: center;
                border-radius: 12px;
                color: #fff;
                display: inline-flex;
                height: 42px;
                justify-content: center;
                width: 42px;
            }

            .module-card__metric {
                font-size: 2rem;
                font-weight: 700;
                line-height: 1.05;
            }

            .module-card__links {
                display: flex;
                flex-wrap: wrap;
                gap: .5rem;
                margin-top: auto;
            }

            .module-card__links .btn {
                border-radius: 8px;
                font-size: .82rem;
                padding: .38rem .75rem;
                color: #4b5563;
                background: #f8fafc;
                border: 1px solid rgba(148, 163, 184, .26);
            }

            .status-pill {
                border-radius: 999px;
                color: #475569;
                background: rgba(148, 163, 184, .12);
                padding: .35rem .75rem;
                display: inline-flex;
                align-items: center;
                font-size: .82rem;
                font-weight: 600;
            }

            .dashboard-queue .table {
                border-color: rgba(0, 0, 0, .08);
            }

            .dashboard-queue .table-hover tbody tr:hover {
                background: rgba(15, 23, 42, .04);
            }

            .dashboard-queue .table td,
            .dashboard-queue .table th {
                vertical-align: middle;
            }

            @media (max-width: 767.98px) {
                .dashboard-hero__body {
                    flex-direction: column;
                }

                .dashboard-hero__metric {
                    text-align: left;
                    width: 100%;
                }

                .module-card .card-body {
                    min-height: 0;
                }
            }
        </style>
    @endpush

    <div class="dashboard-hero">
        <div class="dashboard-hero__body">
            <div>
                <div class="text-muted small text-uppercase font-weight-bold">Operational Focus</div>
                <h4 class="mb-1">Keep approvals, absences, compliance, and payroll moving.</h4>
                <div class="text-muted">
                    @can('hrm.manage')
                        {{ $metrics['activeEmployees'] }} active staff,
                    @endcan
                    @can('hrm.attendance.manage')
                        {{ $metrics['attendanceToday'] }} attendance records today,
                    @endcan
                    {{ $workQueueCount }} open signals.
                </div>
            </div>
            <div class="dashboard-hero__metric">
                <div class="text-muted small">Work Queue</div>
                <div class="h2 mb-0">{{ $workQueueCount }}</div>
                <div class="small text-muted">open signals</div>
            </div>
        </div>
    </div>

    @can('users.manage')
        @if($organization)
            <x-adminlte-card title="Subscription & Modules" icon="fas fa-puzzle-piece" theme="info">
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
                    <div>
                        <strong>{{ $organization->plan }}</strong>
                        <span class="badge badge-{{ $organization->subscription_status === 'Active' ? 'success' : ($organization->subscription_status === 'Suspended' ? 'danger' : 'warning') }} ml-2">
                            {{ $organization->subscription_status }}
                        </span>
                        <span class="badge badge-{{ $organization->billing_status === 'Current' ? 'success' : 'warning' }} ml-1">
                            {{ $organization->billing_status }}
                        </span>
                        @if($organization->subscription_ends_at)
                            <span class="text-muted ml-2">Ends {{ $organization->subscription_ends_at->format('M d, Y') }}</span>
                        @endif
                    </div>
                    <a href="{{ route('organization.subscription.show') }}" class="btn btn-sm btn-outline-info">
                        <i class="fas fa-eye mr-1"></i> View Details
                    </a>
                </div>
                <div class="row">
                    @foreach($organization->modules as $module)
                        @php
                            $isActive = in_array($module->pivot->status, ['Active', 'Trial'], true)
                                && (! $module->pivot->expires_at || \Illuminate\Support\Carbon::parse($module->pivot->expires_at)->isFuture());
                        @endphp
                        <div class="col-md-4 mb-2">
                            <div class="border rounded p-2 h-100">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span><i class="{{ $module->icon }} mr-1 text-muted"></i>{{ $module->name }}</span>
                                    <span class="badge badge-{{ $isActive ? 'success' : 'secondary' }}">{{ $module->pivot->status }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-adminlte-card>
        @endif
    @endcan

    <div class="row">
        @if($moduleIsActive('hr_management') && $can('hrm.manage'))
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $metrics['activeEmployees'] }}" text="Active Employees" icon="fas fa-users" theme="info" url="{{ route('hrm.employees.index') }}" url-text="Open employees"/>
        </div>
        @endif
        @if($moduleIsActive('timesheet_management') && $can('hrm.attendance.manage'))
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $metrics['attendanceToday'] }}" text="Attendance Today" icon="fas fa-user-clock" theme="success" url="{{ route('hrm.attendance.index') }}" url-text="Record attendance"/>
        </div>
        @endif
        @if($moduleIsActive('leave_management') && $can('hrm.leave.request'))
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $metrics['pendingLeave'] }}" text="Pending Leave Requests" icon="fas fa-calendar-check" theme="warning" url="{{ route('hrm.leave-requests.index', ['status' => 'Submitted']) }}" url-text="Review leave"/>
        </div>
        @endif
        @if($moduleIsActive('leave_management') && $can('hrm.leave.approve'))
        <div class="col-lg-3 col-6">
            <x-adminlte-small-box title="{{ $metrics['finalApprovalLeave'] }}" text="Leave Awaiting Final Approval" icon="fas fa-check-double" theme="danger" url="{{ route('hrm.leave-requests.index', ['status' => 'Supervisor Approved']) }}" url-text="Final approve"/>
        </div>
        @endif
    </div>

    <div class="row">
        @if($moduleIsActive('hr_management') && $can('hrm.manage'))
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Expiring Contracts" text="{{ $metrics['contractsExpiring'] }}" icon="fas fa-file-contract" theme="warning"/>
        </div>
        @endif
        @if($moduleIsActive('payroll') && $can('payroll.manage'))
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Active Salaries" text="{{ $metrics['activeSalaries'] }}" icon="fas fa-money-check-alt" theme="success"/>
        </div>
        @endif
        @if($moduleIsActive('payroll') && $can('payroll.payslip.view-own'))
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Payslips" text="{{ $metrics['generatedPayslips'] }}" icon="fas fa-receipt" theme="primary"/>
        </div>
        @endif
        @if($moduleIsActive('hr_management') && $can('hrm.manage'))
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Documents Expiring" text="{{ $metrics['documentsExpiring'] }}" icon="fas fa-folder-open" theme="danger"/>
        </div>
        @endif
    </div>

    <div class="row">
        @foreach($moduleCards as $card)
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card module-card">
                    <div class="card-body">
                        <div class="module-card__top">
                            <div>
                                <div class="text-muted small text-uppercase font-weight-bold">{{ $card['subtitle'] }}</div>
                                <h5 class="mb-0">{{ $card['title'] }}</h5>
                            </div>
                            <span class="module-icon bg-{{ $card['theme'] }}">
                                <i class="{{ $card['icon'] }}"></i>
                            </span>
                        </div>

                        <div>
                            <div class="module-card__metric">{{ $card['metric'] }}</div>
                            <div class="text-muted small">{{ $card['metricLabel'] }}</div>
                        </div>

                        <div class="module-card__links">
                            @foreach($card['actions'] as $action)
                                <a href="{{ $action['url'] }}" class="btn btn-sm">{{ $action['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-lg-8">
            <x-adminlte-card title="Work Queue" icon="fas fa-list-check" theme="primary">
                <div class="table-responsive dashboard-queue">
                    <table class="table table-sm table-hover text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Area</th>
                                <th>Item</th>
                                <th>Due / Period</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($moduleIsActive('leave_management') && $can('hrm.leave.supervisor-approve'))
                                @foreach($pendingLeaveRequests as $leave)
                                    <tr>
                                        <td><span class="status-pill">Leave</span></td>
                                        <td>{{ $leave->employee->full_name ?? 'Unknown employee' }} - {{ $leave->leaveType->name ?? 'Leave' }}</td>
                                        <td>{{ $leave->start_date->format('M d') }} - {{ $leave->end_date->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.leave-requests.index', ['status' => 'Submitted']) }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('leave_management') && $can('hrm.leave.approve'))
                                @foreach($finalApprovalLeaveRequests as $leave)
                                    <tr>
                                        <td><span class="status-pill">Final Approval</span></td>
                                        <td>{{ $leave->employee->full_name ?? 'Unknown employee' }} - {{ $leave->leaveType->name ?? 'Leave' }}</td>
                                        <td>{{ $leave->start_date->format('M d') }} - {{ $leave->end_date->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.leave-requests.index', ['status' => 'Supervisor Approved']) }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($canSeeLeaveStartingSoon)
                                @foreach($leaveStartingSoon as $leave)
                                    <tr>
                                        <td><span class="status-pill">Upcoming Leave</span></td>
                                        <td>{{ $leave->employee->full_name ?? 'Unknown employee' }} - {{ $leave->leaveType->name ?? 'Leave' }}</td>
                                        <td>Starts {{ $leave->start_date->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.leave-calendar.index', ['period_date' => $leave->start_date->toDateString(), 'mode' => 'week']) }}" class="btn btn-sm btn-light border">Calendar</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('timesheet_management') && $can('hrm.timesheets.manage'))
                                @foreach($pendingTimesheets as $timesheet)
                                    <tr>
                                        <td><span class="status-pill">Timesheet</span></td>
                                        <td>{{ $timesheet->employee->full_name ?? 'Unknown employee' }} - {{ number_format((float) $timesheet->entries->sum('hours_worked'), 2) }} hrs</td>
                                        <td>{{ $timesheet->period_start->format('M d') }} - {{ $timesheet->period_end->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.timesheets.index', ['status' => 'Submitted']) }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('payroll') && $can('payroll.process'))
                                @foreach($openPayrollRuns as $run)
                                    <tr>
                                        <td><span class="status-pill">Payroll</span></td>
                                        <td>{{ $run->period->name ?? 'Payroll run' }} - {{ $run->status }}</td>
                                        <td>{{ number_format((float) $run->net_total, 2) }} net</td>
                                        <td class="text-right"><a href="{{ route('payroll.runs.index', ['run_id' => $run->id]) }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('hr_management') && $can('hrm.manage'))
                                @foreach($expiringContracts as $contract)
                                    <tr>
                                        <td><span class="status-pill">Contract</span></td>
                                        <td>{{ $contract->employee->full_name ?? 'Unknown employee' }}</td>
                                        <td>Ends {{ $contract->end_date->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.contracts.index') }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach

                                @foreach($expiringDocuments as $document)
                                    <tr>
                                        <td><span class="status-pill">Document</span></td>
                                        <td>{{ $document->employee->full_name ?? 'Unknown employee' }} - {{ $document->title }}</td>
                                        <td>
                                            @if($document->expires_at->lt(today()))
                                                Expired {{ $document->expires_at->format('M d, Y') }}
                                            @else
                                                Expires {{ $document->expires_at->format('M d, Y') }}
                                            @endif
                                        </td>
                                        <td class="text-right"><a href="{{ route('hrm.documents.index', ['employee_id' => $document->employee_id]) }}" class="btn btn-sm btn-light border">Open</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('payroll') && $can('payroll.manage'))
                                @foreach($salaryGradeAlerts as $salary)
                                    <tr>
                                        <td><span class="status-pill">Salary Grade</span></td>
                                        <td>{{ $salary->employee->full_name ?? 'Unknown employee' }} - Grade {{ $salary->salary_grade }}</td>
                                        <td>{{ number_format((float) $salary->basic_salary, 2) }}</td>
                                        <td class="text-right"><a href="{{ route('payroll.salary-setup.index') }}" class="btn btn-sm btn-light border">Review</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($moduleIsActive('hr_management') && $can('hrm.manage'))
                                @foreach($upcomingHolidays as $item)
                                    <tr>
                                        <td><span class="status-pill">Holiday</span></td>
                                        <td>{{ $item['holiday']->name }}</td>
                                        <td>{{ $item['next_date']->format('M d, Y') }}</td>
                                        <td class="text-right"><a href="{{ route('hrm.configuration.index') }}" class="btn btn-sm btn-light border">Configure</a></td>
                                    </tr>
                                @endforeach
                            @endif

                            @if($workQueueCount === 0)
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">
                                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                        <div>No urgent work items right now.</div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Compliance Snapshot" icon="fas fa-shield-alt" theme="warning">
                <div class="list-group list-group-flush">
                    @if($moduleIsActive('hr_management') && $can('hrm.manage'))
                        <a href="{{ route('hrm.documents.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Expiring Documents
                            <span class="badge badge-danger">{{ $metrics['documentsExpiring'] }}</span>
                        </a>
                        <a href="{{ route('hrm.configuration.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Upcoming Holidays
                            <span class="badge badge-secondary">{{ $upcomingHolidays->count() }}</span>
                        </a>
                    @endif
                    @can('platform.manage')
                        <a href="{{ route('admin.organizations.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Active Subscriptions
                            <span class="badge badge-success">{{ $metrics['activeSubscriptions'] }}</span>
                        </a>
                    @endcan
                    @if($moduleIsActive('payroll') && $can('payroll.manage'))
                        <a href="{{ route('payroll.salary-setup.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Salary Grade Alerts
                            <span class="badge badge-warning">{{ $salaryGradeAlerts->count() }}</span>
                        </a>
                    @endif
                    @if($moduleIsActive('leave_management') && $can('hrm.leave.approve'))
                        <a href="{{ route('hrm.leave-requests.index', ['status' => 'Supervisor Approved']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            Final Leave Approvals
                            <span class="badge badge-danger">{{ $metrics['finalApprovalLeave'] }}</span>
                        </a>
                    @endif
                    @if(! $can('platform.manage') && ! $can('hrm.manage') && ! $can('payroll.manage') && ! $can('hrm.leave.approve'))
                        <div class="text-center text-muted py-4">No compliance alerts for your role.</div>
                    @endif
                </div>
            </x-adminlte-card>

            <x-adminlte-card title="Quick Links" icon="fas fa-bolt" theme="teal">
                <div class="list-group list-group-flush">
                    @can('employee.portal')
                        <a href="{{ route('self-service.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">My Self-Service <i class="fas fa-chevron-right text-muted"></i></a>
                    @endcan
                    @can('platform.manage')
                        <a href="{{ route('admin.organizations.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Organizations <i class="fas fa-chevron-right text-muted"></i></a>
                    @endcan
                    @can('users.manage')
                        @if($moduleIsActive('hr_management'))
                            <a href="{{ route('admin.users.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Users & Roles <i class="fas fa-chevron-right text-muted"></i></a>
                        @endif
                        <a href="{{ route('organization.subscription.show') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Subscription & Modules <i class="fas fa-chevron-right text-muted"></i></a>
                    @endcan
                    @if($moduleIsActive('hr_management') && $can('hrm.manage'))
                        <a href="{{ route('hrm.structure.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Departments & Positions <i class="fas fa-chevron-right text-muted"></i></a>
                        <a href="{{ route('hrm.employees.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Employees <i class="fas fa-chevron-right text-muted"></i></a>
                        <a href="{{ route('hrm.contracts.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Contracts <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('timesheet_management') && $can('hrm.attendance.manage'))
                        <a href="{{ route('hrm.attendance.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Attendance <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('leave_management') && $can('hrm.leave.request'))
                        <a href="{{ route('hrm.leave-requests.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Leave Requests <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('timesheet_management') && $can('hrm.timesheets.manage'))
                        <a href="{{ route('hrm.timesheets.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Timesheets <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('project_management') && $can('projects.view'))
                        <a href="{{ route('projects.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Projects <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('payroll') && $can('payroll.manage'))
                        <a href="{{ route('payroll.salary-setup.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Salary Setup <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('payroll') && $can('payroll.process'))
                        <a href="{{ route('payroll.runs.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Payroll Runs <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('payroll') && $can('payroll.payslip.view-own'))
                        <a href="{{ route('payroll.payslips.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Payslips <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('advance_retirement') && $can('advance.view'))
                        <a href="{{ route('advance-retirement.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Advance & Retirement <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                    @if($moduleIsActive('payroll') && $can('payroll.view'))
                        <a href="{{ route('reports.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">Reports <i class="fas fa-chevron-right text-muted"></i></a>
                    @endif
                </div>
            </x-adminlte-card>
        </div>
    </div>
@stop
