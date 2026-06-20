@extends('adminlte::page')

@section('title', 'Timesheets')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Timesheets</h1>
            <span class="text-muted">Weekly employee timesheets, entries, and approvals</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#timesheet-entry-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="timesheet-entry-panel">
                <i class="fas fa-calendar-week mr-1"></i> Open Weekly Timesheet
            </button>
            <a href="{{ route('hrm.attendance.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-user-clock mr-1"></i> Attendance
            </a>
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
        <x-adminlte-alert theme="danger" title="Please review the timesheet form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <datalist id="project-options">
        @foreach($projects as $project)
            <option value="{{ $project }}"></option>
        @endforeach
    </datalist>
    <datalist id="activity-options">
        @foreach($activityOptions as $activity)
            <option value="{{ $activity['name'] }}" label="{{ $activity['project'] ? $activity['project'].' project' : 'Activity' }}"></option>
        @endforeach
    </datalist>

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Timesheets" text="{{ $summary['total'] }}" icon="fas fa-clock" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Submitted" text="{{ $summary['submitted'] }}" icon="fas fa-paper-plane" theme="primary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Approved" text="{{ $summary['approved'] }}" icon="fas fa-check-circle" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Total Hours" text="{{ number_format((float) $summary['hours'], 2) }}" icon="fas fa-hourglass-half" theme="warning"/>
        </div>
    </div>

    @if($canManageTimesheets)
        <x-adminlte-card title="Timesheet Effort Report" icon="fas fa-filter" theme="info">
            <form method="GET" action="{{ route('hrm.timesheets.index') }}">
                <div class="row">
                    <div class="col-md-3">
                        <x-adminlte-input name="date_from" label="From" type="date" value="{{ $dateFrom }}" required/>
                    </div>
                    <div class="col-md-3">
                        <x-adminlte-input name="date_to" label="To" type="date" value="{{ $dateTo }}" required/>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-select name="project" label="Project Charged">
                            <option value="">All projects</option>
                            @foreach($projects as $project)
                                <option value="{{ $project }}" @selected($selectedProject === $project)>{{ $project }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-info btn-block mb-3">
                            <i class="fas fa-sync mr-1"></i> Refresh
                        </button>
                    </div>
                </div>
            </form>
            <a href="{{ route('hrm.timesheets.export', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'project' => $selectedProject]) }}" class="btn btn-outline-success btn-sm">
                <i class="fas fa-file-csv mr-1"></i> Export CSV
            </a>
        </x-adminlte-card>

        <div class="row">
            <div class="col-lg-6">
                <x-adminlte-card title="Hours Charged By Project" icon="fas fa-project-diagram" theme="primary">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Project</th>
                                    <th class="text-right">Employees</th>
                                    <th class="text-right">Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($projectSummary as $row)
                                    <tr>
                                        <td>{{ $row->project_name }}</td>
                                        <td class="text-right">{{ $row->employees }}</td>
                                        <td class="text-right">{{ number_format((float) $row->hours, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No project hours recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-adminlte-card>
            </div>

            <div class="col-lg-6">
                <x-adminlte-card title="Hours Charged By Activity" icon="fas fa-tasks" theme="success">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Activity</th>
                                    <th>Project</th>
                                    <th class="text-right">Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($activitySummary as $row)
                                    <tr>
                                        <td>{{ $row->activity }}</td>
                                        <td>{{ $row->project_name }}</td>
                                        <td class="text-right">{{ number_format((float) $row->hours, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No activity hours recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-adminlte-card>
            </div>
        </div>

        <x-adminlte-card title="Charged Effort Records" icon="fas fa-table" theme="secondary">
            <div class="table-responsive">
                <table class="table table-sm table-hover text-nowrap mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Project Charged</th>
                            <th>Activity Charged</th>
                            <th>Status</th>
                            <th class="text-right">Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($effortRows as $row)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($row->work_date)->format('M d, Y') }}</td>
                                <td>
                                    <strong>{{ $row->employee_name }}</strong>
                                    <div class="text-muted small">{{ $row->employee_code }}</div>
                                </td>
                                <td>{{ $row->department_name }}</td>
                                <td>{{ $row->project_name }}</td>
                                <td>{{ $row->activity }}</td>
                                <td><span class="badge badge-secondary">{{ $row->status }}</span></td>
                                <td class="text-right">{{ number_format((float) $row->hours_worked, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">No charged effort records found for this filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-adminlte-card>
    @endif

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="timesheet-entry-panel">
    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Weekly Timesheet" icon="fas fa-calendar-week" theme="success">
                <form method="GET" action="{{ route('hrm.timesheets.index') }}" class="mb-3">
                    <x-adminlte-input name="week_start" label="Week Start" type="date" value="{{ $weekStart }}"/>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-calendar-day mr-1"></i> Load Week
                    </button>
                </form>

                <form method="POST" action="{{ route('hrm.timesheets.store') }}">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ $weekStart }}">
                    <x-adminlte-select name="employee_id" label="Employee" required>
                        <option value="">Select employee</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((int) old('employee_id', $selectedEmployeeId) === $employee->id)>
                                {{ $employee->full_name }} ({{ $employee->employee_code }})
                            </option>
                        @endforeach
                    </x-adminlte-select>

                    <x-adminlte-select name="status" label="Status" required>
                        <option value="Draft" @selected(old('status') === 'Draft')>Draft</option>
                        <option value="Submitted" @selected(old('status', 'Submitted') === 'Submitted')>Submitted</option>
                    </x-adminlte-select>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered timesheet-matrix">
                            <thead>
                                <tr>
                                    <th style="min-width: 180px;">Project Charged</th>
                                    <th style="min-width: 180px;">Activity Charged</th>
                                    @foreach($weekDays as $day)
                                        <th class="text-center" style="min-width: 86px;">
                                            {{ $day->format('j') }}
                                            <div class="text-muted small">{{ $day->format('D') }}</div>
                                        </th>
                                    @endforeach
                                    <th class="text-center no-print" style="width: 52px;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="timesheet-entry-rows">
                                @foreach($defaultRows as $row)
                                    <tr>
                                        <td>
                                            <input type="text" list="project-options" name="entries[{{ $row }}][project]" class="form-control form-control-sm" value="{{ old("entries.{$row}.project") }}" placeholder="Select or type project">
                                        </td>
                                        <td>
                                            <input type="text" list="activity-options" name="entries[{{ $row }}][activity]" class="form-control form-control-sm" value="{{ old("entries.{$row}.activity") }}" placeholder="Select or type activity">
                                        </td>
                                        @foreach($weekDays as $dayIndex => $day)
                                            <td>
                                                <input type="number" name="entries[{{ $row }}][hours][{{ $dayIndex }}]" class="form-control form-control-sm day-hours" value="{{ old("entries.{$row}.hours.{$dayIndex}") }}" min="0" max="24" step="0.25" data-day="{{ $dayIndex }}">
                                            </td>
                                        @endforeach
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-xs btn-outline-danger remove-timesheet-row">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="2">Daily Totals</th>
                                    @foreach($weekDays as $dayIndex => $day)
                                        <th class="text-center daily-total" data-day-total="{{ $dayIndex }}">0.00</th>
                                    @endforeach
                                    <th class="text-center no-print">
                                        <button type="button" class="btn btn-xs btn-outline-primary" id="add-timesheet-row">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-success btn-block" @disabled($employees->isEmpty())>
                        <i class="fas fa-save mr-1"></i> Save Weekly Timesheet
                    </button>
                </form>
            </x-adminlte-card>
        </div>
    </div>
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Timesheet Register" icon="fas fa-list" theme="primary">
                <form method="GET" action="{{ route('hrm.timesheets.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-5">
                            <x-adminlte-select name="employee_id" igroup-size="sm">
                                <option value="">All employees</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected($selectedEmployeeId === $employee->id)>
                                        {{ $employee->full_name }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-md-4">
                            <x-adminlte-select name="status" igroup-size="sm">
                                <option value="">All statuses</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm btn-block">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Week</th>
                                <th>Status</th>
                                <th class="text-right">Hours</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($timesheets as $timesheet)
                                @php
                                    $hours = $timesheet->entries->sum('hours_worked');
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $timesheet->employee->full_name ?? 'Unknown employee' }}</strong>
                                        <div class="text-muted small">{{ $timesheet->employee->employee_code ?? '' }}</div>
                                    </td>
                                    <td>
                                        {{ $timesheet->period_start->format('M d') }} - {{ $timesheet->period_end->format('M d, Y') }}
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $timesheet->status === 'Approved' ? 'success' : ($timesheet->status === 'Rejected' ? 'danger' : 'info') }}">
                                            {{ $timesheet->status }}
                                        </span>
                                        @if($timesheet->approved_at)
                                            <div class="text-muted small">{{ $timesheet->approved_at->format('M d, Y') }}</div>
                                        @endif
                                        @if($timesheet->review_comment)
                                            <div class="small text-muted text-wrap">{{ $timesheet->review_comment }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ number_format((float) $hours, 2) }}</td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#timesheet-{{ $timesheet->id }}">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        @php
                                            $actions = $timesheetActions[$timesheet->id] ?? ['canApprove' => false, 'canReject' => false];
                                        @endphp
                                        @if($timesheet->status === 'Submitted' && $actions['canApprove'])
                                            <form method="POST" action="{{ route('hrm.timesheets.approve', $timesheet) }}" class="d-inline">
                                                @csrf
                                                <input type="text" name="review_comment" class="form-control form-control-sm d-inline-block mb-1" style="width: 180px;" placeholder="Review note">
                                                <button type="submit" class="btn btn-xs btn-outline-success">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                            </form>
                                        @endif
                                        @if(in_array($timesheet->status, ['Draft', 'Submitted'], true) && $actions['canReject'])
                                            <form method="POST" action="{{ route('hrm.timesheets.reject', $timesheet) }}" class="d-inline">
                                                @csrf
                                                <input type="text" name="review_comment" class="form-control form-control-sm d-inline-block mb-1" style="width: 180px;" placeholder="Rejection reason" required>
                                                <button type="submit" class="btn btn-xs btn-outline-danger">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No timesheets found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($timesheets->hasPages())
                    <div class="mt-3">
                        {{ $timesheets->links() }}
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>

    @foreach($timesheets as $timesheet)
        <x-adminlte-modal id="timesheet-{{ $timesheet->id }}" title="Timesheet Details" theme="primary" icon="fas fa-clock">
            <p class="mb-2">
                <strong>{{ $timesheet->employee->full_name ?? 'Unknown employee' }}</strong><br>
                {{ $timesheet->period_start->format('M d') }} - {{ $timesheet->period_end->format('M d, Y') }}
            </p>
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Project Charged</th>
                        <th>Activity Charged</th>
                        @foreach($timesheet->period_start->daysUntil($timesheet->period_end->copy()->addDay()) as $day)
                            <th class="text-center">
                                {{ $day->format('j') }}
                                <div class="text-muted small">{{ $day->format('D') }}</div>
                            </th>
                        @endforeach
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($timesheet->entries->groupBy(fn ($entry) => ($entry->project ?: '-').'|'.$entry->activity) as $key => $entries)
                        @php
                            [$project, $activity] = explode('|', $key, 2);
                            $entriesByDate = $entries->keyBy(fn ($entry) => $entry->work_date->toDateString());
                        @endphp
                        <tr>
                            <td>{{ $project }}</td>
                            <td>{{ $activity }}</td>
                            @foreach($timesheet->period_start->daysUntil($timesheet->period_end->copy()->addDay()) as $day)
                                <td class="text-center">
                                    {{ $entriesByDate->has($day->toDateString()) ? number_format((float) $entriesByDate[$day->toDateString()]->hours_worked, 2) : '-' }}
                                </td>
                            @endforeach
                            <td class="text-right">{{ number_format((float) $entries->sum('hours_worked'), 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted">No entries.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="9" class="text-right">Total</th>
                        <th class="text-right">{{ number_format((float) $timesheet->entries->sum('hours_worked'), 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </x-adminlte-modal>
    @endforeach
@stop

@section('js')
    <script>
        (() => {
            const tbody = document.getElementById('timesheet-entry-rows');
            const addButton = document.getElementById('add-timesheet-row');

            if (!tbody || !addButton) {
                return;
            }

            const dayCount = {{ count($weekDays) }};

            const recalculateTotals = () => {
                for (let day = 0; day < dayCount; day += 1) {
                    const total = [...tbody.querySelectorAll(`[data-day="${day}"]`)]
                        .reduce((sum, input) => sum + (Number.parseFloat(input.value) || 0), 0);
                    const totalCell = document.querySelector(`[data-day-total="${day}"]`);
                    if (totalCell) {
                        totalCell.textContent = total.toFixed(2);
                    }
                }
            };

            const makeRow = () => {
                const index = tbody.querySelectorAll('tr').length;
                const tr = document.createElement('tr');
                let html = `
                    <td><input type="text" list="project-options" name="entries[${index}][project]" class="form-control form-control-sm" placeholder="Select or type project"></td>
                    <td><input type="text" list="activity-options" name="entries[${index}][activity]" class="form-control form-control-sm" placeholder="Select or type activity"></td>
                `;

                for (let day = 0; day < dayCount; day += 1) {
                    html += `<td><input type="number" name="entries[${index}][hours][${day}]" class="form-control form-control-sm day-hours" min="0" max="24" step="0.25" data-day="${day}"></td>`;
                }

                html += `
                    <td class="text-center no-print">
                        <button type="button" class="btn btn-xs btn-outline-danger remove-timesheet-row">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                tr.innerHTML = html;
                return tr;
            };

            addButton.addEventListener('click', () => {
                tbody.appendChild(makeRow());
                recalculateTotals();
            });

            tbody.addEventListener('input', (event) => {
                if (event.target.classList.contains('day-hours')) {
                    recalculateTotals();
                }
            });

            tbody.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-timesheet-row');
                if (!button || tbody.querySelectorAll('tr').length === 1) {
                    return;
                }
                button.closest('tr').remove();
                recalculateTotals();
            });

            recalculateTotals();
        })();
    </script>
@stop
