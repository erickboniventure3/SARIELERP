@extends('adminlte::page')

@section('title', 'Leave Calendar')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Leave Calendar</h1>
            <span class="text-muted">Approved staff absences by week or month</span>
        </div>
        <a href="{{ route('hrm.leave-requests.index') }}" class="btn btn-outline-primary btn-sm mt-2 mt-sm-0">
            <i class="fas fa-calendar-check mr-1"></i> Leave Requests
        </a>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-md-6">
            <x-adminlte-info-box title="Employees Away" text="{{ $summary['employees_away'] }}" icon="fas fa-user-minus" theme="warning"/>
        </div>
        <div class="col-lg-3 col-md-6">
            <x-adminlte-info-box title="Approved Absences" text="{{ $summary['approved_absences'] }}" icon="fas fa-calendar-check" theme="info"/>
        </div>
        <div class="col-lg-3 col-md-6">
            <x-adminlte-info-box title="Calendar Days" text="{{ $summary['calendar_days'] }}" icon="fas fa-calendar-day" theme="primary"/>
        </div>
        <div class="col-lg-3 col-md-6">
            <x-adminlte-info-box title="Leave Types" text="{{ $summary['leave_types'] }}" icon="fas fa-tags" theme="success"/>
        </div>
    </div>

    <x-adminlte-card title="Absence Calendar" icon="fas fa-calendar-alt" theme="primary">
        <form method="GET" action="{{ route('hrm.leave-calendar.index') }}" class="mb-3">
            <div class="row align-items-end">
                <div class="col-md-2">
                    <x-adminlte-select name="mode" label="View">
                        <option value="month" @selected($mode === 'month')>Month</option>
                        <option value="week" @selected($mode === 'week')>Week</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-input name="period_date" label="Date" type="date" value="{{ $periodDate }}"/>
                </div>
                <div class="col-md-4">
                    <x-adminlte-select name="employee_id" label="Employee">
                        <option value="">All employees</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($selectedEmployeeId === $employee->id)>
                                {{ $employee->full_name }} ({{ $employee->employee_code }})
                            </option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-block mb-3">
                        <i class="fas fa-filter mr-1"></i> Load
                    </button>
                </div>
            </div>
        </form>

        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
            <a
                href="{{ route('hrm.leave-calendar.index', ['mode' => $mode, 'period_date' => $previousPeriodDate, 'employee_id' => $selectedEmployeeId ?: null]) }}"
                class="btn btn-outline-secondary btn-sm"
            >
                <i class="fas fa-chevron-left"></i>
            </a>
            <div class="text-center px-3">
                <h5 class="mb-0">{{ $periodStart->format('M d, Y') }} - {{ $periodEnd->format('M d, Y') }}</h5>
                <span class="text-muted small">{{ ucfirst($mode) }} view</span>
            </div>
            <a
                href="{{ route('hrm.leave-calendar.index', ['mode' => $mode, 'period_date' => $nextPeriodDate, 'employee_id' => $selectedEmployeeId ?: null]) }}"
                class="btn btn-outline-secondary btn-sm"
            >
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered leave-calendar mb-0">
                <thead class="thead-light">
                    <tr>
                        @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                            <th class="text-center">{{ $weekday }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($calendarWeeks as $week)
                        <tr>
                            @foreach($week as $day)
                                <td class="{{ $day['in_period'] ? '' : 'bg-light text-muted' }} {{ $day['is_today'] ? 'border border-primary' : '' }} {{ $day['is_weekend'] || $day['holidays']->isNotEmpty() ? 'bg-light' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <strong>{{ $day['date']->format('j') }}</strong>
                                        @if($day['events']->isNotEmpty())
                                            <span class="badge badge-primary">{{ $day['events']->count() }}</span>
                                        @elseif($day['holidays']->isNotEmpty())
                                            <span class="badge badge-secondary">Holiday</span>
                                        @endif
                                    </div>

                                    @foreach($day['holidays'] as $holiday)
                                        <div class="small text-danger mb-1">
                                            <i class="fas fa-star"></i> {{ $holiday->name }}
                                        </div>
                                    @endforeach

                                    @forelse($day['events']->take(3) as $leaveRequest)
                                        <div class="leave-calendar-event mb-1">
                                            <span class="badge badge-warning text-wrap text-left">
                                                {{ $leaveRequest->employee->full_name ?? 'Unknown employee' }}
                                            </span>
                                            <div class="small text-muted">
                                                {{ $leaveRequest->leaveType->name ?? 'Leave' }}
                                            </div>
                                        </div>
                                    @empty
                                        <span class="text-muted small">Available</span>
                                    @endforelse

                                    @if($day['events']->count() > 3)
                                        <div class="small text-muted">+{{ $day['events']->count() - 3 }} more</div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-adminlte-card>

    <x-adminlte-card title="Absence List" icon="fas fa-list" theme="info">
        <div class="table-responsive">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Period In View</th>
                        <th class="text-right">Days</th>
                        <th>Department</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($absenceRows as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['request']->employee->full_name ?? 'Unknown employee' }}</strong>
                                <div class="text-muted small">{{ $row['request']->employee->employee_code ?? '' }}</div>
                            </td>
                            <td>{{ $row['request']->leaveType->name ?? 'Leave' }}</td>
                            <td>
                                {{ $row['overlap_start']->format('M d, Y') }}
                                <span class="text-muted">to</span>
                                {{ $row['overlap_end']->format('M d, Y') }}
                            </td>
                            <td class="text-right">{{ $row['days_in_period'] }}</td>
                            <td>{{ $row['request']->employee->department->name ?? 'Not assigned' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No approved absences in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-adminlte-card>
@stop

@section('css')
    <style>
        .leave-calendar {
            table-layout: fixed;
        }

        .leave-calendar th,
        .leave-calendar td {
            min-width: 150px;
            height: 132px;
            vertical-align: top;
        }

        .leave-calendar .badge {
            white-space: normal;
            line-height: 1.2;
        }
    </style>
@stop
