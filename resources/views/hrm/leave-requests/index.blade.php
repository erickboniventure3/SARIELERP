@extends('adminlte::page')

@section('title', $isEmployeeView ? 'Leave' : 'Leave Requests')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">{{ $isEmployeeView ? 'Leave' : 'Leave Requests' }}</h1>
            <span class="text-muted">{{ $isEmployeeView ? 'Apply, track, and manage your leave requests' : 'Create, review, approve, and reject employee leave applications' }}</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#leave-request-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="leave-request-panel">
                <i class="fas fa-plus-circle mr-1"></i> New Request
            </button>
            @if($permissions['canAllocateBalance'])
                <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#leave-balance-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="leave-balance-panel">
                    <i class="fas fa-balance-scale mr-1"></i> Allocate Balance
                </button>
            @endif
            <a href="{{ route('hrm.leave-calendar.index') }}" class="btn btn-outline-primary">
                <i class="fas fa-calendar-alt mr-1"></i> Calendar
            </a>
            @unless($isEmployeeView)
                <a href="{{ route('hrm.attendance.index') }}" class="btn btn-outline-primary">
                    <i class="fas fa-user-clock mr-1"></i> Attendance
                </a>
            @endunless
        </div>
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>
            {{ session('success') }}
        </x-adminlte-alert>
    @endif

    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review the leave request form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="d-flex align-items-center flex-wrap mb-3 leave-pills">
        <button type="button" class="btn btn-light btn-sm mr-2 mb-2" data-toggle="collapse" data-target="#leave-request-panel">
            Apply
        </button>
        <a href="{{ route('hrm.leave-requests.index', ['employee_id' => $isEmployeeView ? ($employees->first()?->id ?? null) : null]) }}" class="btn btn-sm mr-2 mb-2 {{ $isEmployeeView ? 'leave-pill-active' : 'btn-light' }}">My Leave</a>
        <button type="button" class="btn btn-light btn-sm mr-2 mb-2" data-toggle="collapse" data-target="#leave-balance-panel" @disabled(! $permissions['canAllocateBalance'])>
            Entitlements <i class="fas fa-chevron-down ml-1"></i>
        </button>
        @if($isEmployeeView)
            <button type="button" class="btn btn-light btn-sm mr-2 mb-2">
                Reports <i class="fas fa-chevron-down ml-1"></i>
            </button>
        @else
            <a href="{{ route('reports.index') }}" class="btn btn-light btn-sm mr-2 mb-2">
                Reports <i class="fas fa-chevron-down ml-1"></i>
            </a>
            <a href="{{ route('hrm.configuration.index') }}" class="btn btn-light btn-sm mr-2 mb-2">
                Configure <i class="fas fa-chevron-down ml-1"></i>
            </a>
            <a href="{{ route('hrm.leave-requests.index') }}" class="btn btn-sm mr-2 mb-2 leave-pill-active">Leave List</a>
        @endif
        @if($permissions['canAllocateBalance'])
            <button type="button" class="btn btn-light btn-sm mr-2 mb-2" data-toggle="collapse" data-target="#leave-balance-panel">
                Assign Leave
            </button>
        @endif
    </div>

    <x-adminlte-card title="{{ $isEmployeeView ? 'My Leave List' : 'Leave List' }}" icon="fas fa-filter" theme="light" collapsible>
        <form method="GET" action="{{ route('hrm.leave-requests.index') }}">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <x-adminlte-input name="date_from" label="From Date" type="date" value="{{ $dateFrom }}"/>
                </div>
                <div class="col-lg-3 col-md-6">
                    <x-adminlte-input name="date_to" label="To Date" type="date" value="{{ $dateTo }}"/>
                </div>
                <div class="col-lg-3 col-md-6">
                    <x-adminlte-select name="status" label="Show Leave with Status">
                        <option value="">-- Select --</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                        @endforeach
                    </x-adminlte-select>
                    @if($selectedStatus)
                        <span class="badge badge-light">{{ $selectedStatus }} <a href="{{ route('hrm.leave-requests.index', request()->except('status')) }}" class="text-muted">&times;</a></span>
                    @elseif($isEmployeeView)
                        <div class="leave-status-chips">
                            @foreach($employeeStatusChips as $chip)
                                <span class="badge badge-light">{{ $chip }} <span class="text-muted">&times;</span></span>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="col-lg-3 col-md-6">
                    <x-adminlte-select name="leave_type_id" label="Leave Type">
                        <option value="">-- Select --</option>
                        @foreach($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}" @selected($selectedLeaveTypeId === $leaveType->id)>{{ $leaveType->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                @unless($isEmployeeView)
                    <div class="col-lg-3 col-md-6">
                        <x-adminlte-input name="employee_name" label="Employee Name" value="{{ $selectedEmployeeName }}" placeholder="Type for hints..."/>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <x-adminlte-select name="department_id" label="Sub Unit">
                            <option value="">-- Select --</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-lg-3 col-md-6 d-flex align-items-center">
                        <div class="custom-control custom-switch mt-3">
                            <input type="checkbox" name="include_past_employees" value="1" class="custom-control-input" id="include-past-employees" @checked($includePastEmployees)>
                            <label class="custom-control-label" for="include-past-employees">Include Past Employees</label>
                        </div>
                    </div>
                @endunless
            </div>
            <hr>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <span class="text-muted small">* Required</span>
                <div>
                    <a href="{{ route('hrm.leave-requests.index') }}" class="btn btn-outline-primary btn-sm px-4">Reset</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4 ml-2">Search</button>
                </div>
            </div>
        </form>
    </x-adminlte-card>

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="leave-request-panel">
        <x-adminlte-card title="{{ $isEmployeeView ? 'Apply for Leave' : 'New Leave Request' }}" icon="fas fa-plus-circle" theme="success">
            <form method="POST" action="{{ route('hrm.leave-requests.store') }}">
                @csrf
                <div class="row">
                    @if($isEmployeeView)
                        <input type="hidden" name="employee_id" value="{{ $currentEmployee?->id }}">
                        <input type="hidden" name="supervisor_id" value="{{ $currentEmployee?->supervisor_id }}">
                        <input type="hidden" name="status" value="Submitted">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label>Requesting As</label>
                                <div class="leave-readonly-field">
                                    <strong>{{ $currentEmployee?->full_name ?? 'No employee linked' }}</strong>
                                    <div class="text-muted small">{{ $currentEmployee?->employee_code ?? 'Ask HR to link your employee profile' }}</div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="col-lg-4">
                            <x-adminlte-select name="employee_id" label="Employee" required>
                                <option value="">Select employee</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
                                        {{ $employee->full_name }} ({{ $employee->employee_code }})
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                    @endif
                    <div class="col-lg-4">
                        <x-adminlte-select name="leave_type_id" label="Leave Type" required>
                            <option value="">Select leave type</option>
                            @foreach($leaveTypes as $leaveType)
                                <option value="{{ $leaveType->id }}" @selected((int) old('leave_type_id') === $leaveType->id)>
                                    {{ $leaveType->name }} - {{ $leaveType->default_days }} days
                                </option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    @if($isEmployeeView)
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label>My Leave Balance</label>
                                <div class="leave-readonly-field">
                                    @forelse($leaveBalances as $balance)
                                        <div class="d-flex justify-content-between">
                                            <span>{{ $balance->leaveType->name ?? 'Leave' }}</span>
                                            <strong>{{ number_format((float) $balance->remaining_days, 1) }}</strong>
                                        </div>
                                    @empty
                                        <span class="text-muted">No leave balance allocated.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="col-lg-4">
                            <x-adminlte-select name="supervisor_id" label="Supervisor">
                                <option value="">No supervisor</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((int) old('supervisor_id') === $employee->id)>
                                        {{ $employee->full_name }} ({{ $employee->employee_code }})
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                    @endif
                    <div class="col-md-3">
                        <x-adminlte-input name="start_date" label="Start Date" type="date" value="{{ old('start_date') }}" required/>
                    </div>
                    <div class="col-md-3">
                        <x-adminlte-input name="end_date" label="End Date" type="date" value="{{ old('end_date') }}" required/>
                    </div>
                    <div class="col-md-3">
                        <x-adminlte-input name="days_requested" label="Days" type="number" step="0.5" min="0.5" value="{{ old('days_requested') }}" required/>
                    </div>
                    @unless($isEmployeeView)
                        <div class="col-md-3">
                            <x-adminlte-select name="status" label="Status" required>
                                @foreach(['Draft', 'Submitted'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', 'Submitted') === $status)>{{ $status }}</option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                    @endunless
                    <div class="col-12">
                        <x-adminlte-textarea name="reason" label="Reason" rows="2">{{ old('reason') }}</x-adminlte-textarea>
                    </div>
                </div>

                <div class="text-muted small mb-3">Weekends and configured holidays are excluded.</div>
                <button type="submit" class="btn btn-success" @disabled(($isEmployeeView && ! $currentEmployee) || $employees->isEmpty() || $leaveTypes->isEmpty())>
                    <i class="fas fa-save mr-1"></i> Save Request
                </button>
            </form>
        </x-adminlte-card>
    </div>

    @if($permissions['canAllocateBalance'])
        <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="leave-balance-panel">
            <x-adminlte-card title="Allocate Leave Balance" icon="fas fa-balance-scale" theme="primary">
                <form method="POST" action="{{ route('hrm.leave-balances.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-lg-4">
                            <x-adminlte-select name="employee_id" label="Employee" required>
                                <option value="">Select employee</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
                                        {{ $employee->full_name }} ({{ $employee->employee_code }})
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-lg-4">
                            <x-adminlte-select name="leave_type_id" label="Leave Type" required>
                                <option value="">Select leave type</option>
                                @foreach($leaveTypes as $leaveType)
                                    <option value="{{ $leaveType->id }}" @selected((int) old('leave_type_id') === $leaveType->id)>
                                        {{ $leaveType->name }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <x-adminlte-input name="year" label="Year" type="number" value="{{ old('year', $currentYear) }}" required/>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <x-adminlte-input name="allocated_days" label="Allocated Days" type="number" step="0.5" min="0" value="{{ old('allocated_days') }}" required/>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" @disabled($employees->isEmpty() || $leaveTypes->isEmpty())>
                        <i class="fas fa-save mr-1"></i> Save Balance
                    </button>
                </form>
            </x-adminlte-card>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="({{ $leaveRequests->total() }}) Records Found" icon="fas fa-list" theme="light">
                <div class="table-responsive">
                    <table class="table table-hover leave-list-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 36px;"><input type="checkbox" disabled></th>
                                <th>Date</th>
                                <th>Employee Name</th>
                                <th>Leave Type</th>
                                <th>Leave Balance (Days)</th>
                                <th>Number of Days</th>
                                <th>Status</th>
                                <th>Comments</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaveRequests as $leaveRequest)
                                    @php
                                        $actions = $leaveActions->get($leaveRequest->id, ['canSupervisorApprove' => false, 'canFinalApprove' => false, 'canReject' => false, 'canCancel' => false]);
                                        $displayStatus = $leaveRequest->status;
                                        if ($isEmployeeView && in_array($leaveRequest->status, ['Draft', 'Submitted', 'Supervisor Approved'], true)) {
                                            $displayStatus = 'Pending Approval';
                                        } elseif ($isEmployeeView && $leaveRequest->status === 'Approved') {
                                            $displayStatus = $leaveRequest->start_date->isFuture() ? 'Scheduled' : 'Taken';
                                        }
                                        $statusTheme = match ($displayStatus) {
                                            'Taken', 'Approved' => 'success',
                                            'Rejected' => 'danger',
                                            'Scheduled', 'Supervisor Approved' => 'warning',
                                            'Cancelled' => 'secondary',
                                            default => 'info',
                                        };
                                    @endphp
                                <tr>
                                    <td><input type="checkbox" disabled></td>
                                    <td>
                                        {{ $leaveRequest->start_date->format('Y-m-d') }}
                                        <div class="text-muted small">to {{ $leaveRequest->end_date->format('Y-m-d') }}</div>
                                    </td>
                                    <td>
                                        <strong>{{ $leaveRequest->employee->full_name ?? 'Unknown employee' }}</strong>
                                        <div class="text-muted small">
                                            {{ $leaveRequest->employee->employee_code ?? '' }}
                                            @if($leaveRequest->supervisor)
                                                &middot; Supervisor: {{ $leaveRequest->supervisor->full_name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $leaveRequest->leaveType->name ?? 'Unknown type' }}</td>
                                    <td>
                                        @php($balance = $balanceLookup->get($leaveRequest->employee_id.'-'.$leaveRequest->leave_type_id))
                                        @if($balance)
                                            {{ number_format((float) $balance->remaining_days, 2) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ number_format((float) $leaveRequest->days_requested, 2) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $statusTheme }}">
                                            {{ $displayStatus }} ({{ number_format((float) $leaveRequest->days_requested, 2) }})
                                        </span>
                                    </td>
                                    <td class="text-wrap" style="min-width: 180px;">
                                        {{ $leaveRequest->reason ?: '-' }}
                                        @if($leaveRequest->supervisor_reviewed_at)
                                            <div class="text-muted small">Supervisor: {{ $leaveRequest->supervisor_reviewed_at->format('M d, Y') }}</div>
                                        @endif
                                        @if($leaveRequest->supervisor_comment)
                                            <div class="small text-muted text-wrap">Supervisor note: {{ $leaveRequest->supervisor_comment }}</div>
                                        @endif
                                        @if($leaveRequest->approved_at)
                                            <div class="text-muted small">Final: {{ $leaveRequest->approved_at->format('M d, Y') }}</div>
                                        @endif
                                        @if($leaveRequest->final_approval_comment)
                                            <div class="small text-muted text-wrap">Final note: {{ $leaveRequest->final_approval_comment }}</div>
                                        @endif
                                        @if($leaveRequest->rejection_reason)
                                            <div class="small text-danger text-wrap">Rejected: {{ $leaveRequest->rejection_reason }}</div>
                                        @endif
                                        @if(($auditTrail->get($leaveRequest->id) ?? collect())->isNotEmpty())
                                            <div class="small text-muted mt-1">
                                                @foreach(($auditTrail->get($leaveRequest->id) ?? collect())->take(3) as $audit)
                                                    <div>{{ str_replace('leave.request.', '', $audit->action) }} &middot; {{ $audit->created_at->format('M d, H:i') }}</div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @if($actions['canCancel'])
                                            <form method="POST" action="{{ route('hrm.leave-requests.cancel', $leaveRequest) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning leave-action-button">
                                                    Cancel
                                                </button>
                                            </form>
                                        @endif
                                        @if(in_array($leaveRequest->status, ['Draft', 'Submitted'], true) && $actions['canSupervisorApprove'])
                                            <form method="POST" action="{{ route('hrm.leave-requests.supervisor-approve', $leaveRequest) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="supervisor_comment" value="Approved from leave list.">
                                                <button type="submit" class="btn btn-sm btn-success leave-action-button">
                                                    Approve
                                                </button>
                                            </form>
                                        @endif
                                        @if($leaveRequest->status === 'Supervisor Approved' && $actions['canFinalApprove'])
                                            <form method="POST" action="{{ route('hrm.leave-requests.approve', $leaveRequest) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="final_approval_comment" value="Approved from leave list.">
                                                <button type="submit" class="btn btn-sm btn-success leave-action-button">
                                                    Approve
                                                </button>
                                            </form>
                                        @endif
                                        @if($leaveRequest->status !== 'Rejected' && $actions['canReject'])
                                            <form method="POST" action="{{ route('hrm.leave-requests.reject', $leaveRequest) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="rejection_reason" value="Rejected from leave list.">
                                                <button type="submit" class="btn btn-sm btn-danger leave-action-button">
                                                    Reject
                                                </button>
                                            </form>
                                        @endif
                                        @if(! $actions['canSupervisorApprove'] && ! $actions['canFinalApprove'] && ! $actions['canReject'] && ! $actions['canCancel'])
                                            <button type="button" class="btn btn-sm btn-light" disabled>
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No leave requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($leaveRequests->hasPages())
                    <div class="mt-3">
                        {{ $leaveRequests->links() }}
                    </div>
                @endif
            </x-adminlte-card>

            <x-adminlte-card title="Leave Balances ({{ $currentYear }})" icon="fas fa-chart-bar" theme="info">
                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Leave Type</th>
                                <th class="text-right">Allocated</th>
                                <th class="text-right">Used</th>
                                <th class="text-right">Remaining</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaveBalances as $balance)
                                <tr>
                                    <td>{{ $balance->employee->full_name ?? 'Unknown employee' }}</td>
                                    <td>{{ $balance->leaveType->name ?? 'Unknown type' }}</td>
                                    <td class="text-right">{{ number_format((float) $balance->allocated_days, 1) }}</td>
                                    <td class="text-right">{{ number_format((float) $balance->used_days, 1) }}</td>
                                    <td class="text-right">
                                        <span class="badge badge-{{ $balance->remaining_days < 0 ? 'danger' : 'success' }}">
                                            {{ number_format((float) $balance->remaining_days, 1) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No leave balances allocated for this year.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>
    </div>
@stop

@section('css')
    <style>
        .leave-pills .btn {
            border: 0;
            border-radius: 999px;
            color: #5f6f8d;
            padding: .5rem 1rem;
        }

        .leave-pill-active {
            background: #fde7ff;
            color: #e252e6;
        }

        .leave-list-table thead th {
            background: #eef1f7;
            border-bottom: 0;
            color: #5f6f8d;
            font-size: .78rem;
        }

        .leave-list-table tbody tr {
            background: #fff;
        }

        .leave-list-table tbody td {
            vertical-align: middle;
        }

        .leave-action-button {
            border-radius: 999px;
            min-width: 118px;
            margin-bottom: .25rem;
        }

        .leave-readonly-field {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            min-height: 38px;
            padding: .55rem .75rem;
            background: #f8fafc;
        }
    </style>
@stop
