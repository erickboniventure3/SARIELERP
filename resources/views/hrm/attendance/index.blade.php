@extends('adminlte::page')

@section('title', 'Attendance')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Attendance</h1>
            <span class="text-muted">Record daily employee attendance and review recent entries</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="collapse" data-target="#attendance-record-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="attendance-record-panel">
                <i class="fas fa-clipboard-check mr-1"></i> Record Attendance
            </button>
            <a href="{{ route('hrm.employees.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-users mr-1"></i> Employees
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
        <x-adminlte-alert theme="danger" title="Please review the attendance form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        @foreach($summary as $summaryStatus => $count)
            <div class="col-lg-2 col-md-4 col-6">
                <x-adminlte-info-box
                    title="{{ $summaryStatus }}"
                    text="{{ $count }}"
                    icon="fas fa-user-check"
                    theme="{{ $summaryStatus === 'Present' ? 'success' : ($summaryStatus === 'Absent' ? 'danger' : 'info') }}"
                />
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-lg-8">
            <x-adminlte-card title="Daily Register" icon="fas fa-clipboard-check" theme="primary">
                <form method="GET" action="{{ route('hrm.attendance.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-4">
                            <x-adminlte-input name="attendance_date" label="Attendance Date" type="date" value="{{ $attendanceDate }}"/>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary mb-3">
                                <i class="fas fa-calendar-day mr-1"></i> Load Date
                            </button>
                        </div>
                    </div>
                </form>

                <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="attendance-record-panel">
                    <form method="POST" action="{{ route('hrm.attendance.store') }}">
                        @csrf
                        <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">

                        <div class="table-responsive">
                            <table class="table table-hover text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Status</th>
                                    <th>Clock In</th>
                                    <th>Clock Out</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employees as $employee)
                                    @php($record = $records->get($employee->id))
                                    <tr>
                                        <td>
                                            <input type="hidden" name="records[{{ $employee->id }}][employee_id]" value="{{ $employee->id }}">
                                            <strong>{{ $employee->full_name }}</strong>
                                            <div class="text-muted small">
                                                {{ $employee->employee_code }}
                                                @if($employee->department)
                                                    &middot; {{ $employee->department->name }}
                                                @endif
                                                @if($employee->position)
                                                    &middot; {{ $employee->position->title }}
                                                @endif
                                            </div>
                                        </td>
                                        <td style="min-width: 150px;">
                                            <select name="records[{{ $employee->id }}][status]" class="form-control form-control-sm">
                                                @foreach($statuses as $status)
                                                    <option value="{{ $status }}" @selected(old("records.{$employee->id}.status", $record->status ?? 'Present') === $status)>
                                                        {{ $status }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @if($record && str_starts_with((string) $record->notes, 'Auto-synced from approved leave request'))
                                                <span class="badge badge-warning mt-1">Leave synced</span>
                                            @endif
                                        </td>
                                        <td style="min-width: 120px;">
                                            <input type="time" name="records[{{ $employee->id }}][clock_in]" class="form-control form-control-sm" value="{{ old("records.{$employee->id}.clock_in", $record?->clock_in ? substr($record->clock_in, 0, 5) : '') }}">
                                        </td>
                                        <td style="min-width: 120px;">
                                            <input type="time" name="records[{{ $employee->id }}][clock_out]" class="form-control form-control-sm" value="{{ old("records.{$employee->id}.clock_out", $record?->clock_out ? substr($record->clock_out, 0, 5) : '') }}">
                                        </td>
                                        <td style="min-width: 220px;">
                                            <input type="text" name="records[{{ $employee->id }}][notes]" class="form-control form-control-sm" value="{{ old("records.{$employee->id}.notes", $record->notes ?? '') }}" placeholder="Optional note">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No active employees found. Add employees before recording attendance.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary" @disabled($employees->isEmpty())>
                                <i class="fas fa-save mr-1"></i> Save Attendance
                            </button>
                        </div>
                    </form>
                </div>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Recent Attendance" icon="fas fa-history" theme="info">
                <form method="GET" action="{{ route('hrm.attendance.index') }}" class="mb-3">
                    <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">
                    <x-adminlte-select name="status" igroup-size="sm">
                        <option value="">All statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                        @endforeach
                    </x-adminlte-select>
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </button>
                </form>

                <div class="list-group list-group-flush">
                    @forelse($recentRecords as $recent)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $recent->employee->full_name ?? 'Unknown employee' }}</strong>
                                <span class="badge badge-{{ $recent->status === 'Present' ? 'success' : ($recent->status === 'Absent' ? 'danger' : 'info') }}">
                                    {{ $recent->status }}
                                </span>
                            </div>
                            <div class="text-muted small">
                                {{ $recent->attendance_date->format('M d, Y') }}
                                @if($recent->clock_in || $recent->clock_out)
                                    &middot; {{ $recent->clock_in ? substr($recent->clock_in, 0, 5) : '--:--' }} - {{ $recent->clock_out ? substr($recent->clock_out, 0, 5) : '--:--' }}
                                @endif
                            </div>
                            @if($recent->notes)
                                <div class="small">{{ $recent->notes }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No attendance records yet.</div>
                    @endforelse
                </div>

                @if($recentRecords->hasPages())
                    <div class="mt-3">
                        {{ $recentRecords->links() }}
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop
