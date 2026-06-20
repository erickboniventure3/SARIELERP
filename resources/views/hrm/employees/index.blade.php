@extends('adminlte::page')

@section('title', 'Employees')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Employees</h1>
            <span class="text-muted">Manage employee profiles, assignments, contacts, documents, and contracts</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#employee-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="employee-create-panel">
                <i class="fas fa-user-plus mr-1"></i> Add Employee
            </button>
            <a href="{{ route('hrm.documents.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-folder-open mr-1"></i> Documents
            </a>
            <a href="{{ route('hrm.contracts.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-file-contract mr-1"></i> Contracts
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
        <x-adminlte-alert theme="danger" title="Please review the form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Employees" text="{{ $summary['total'] }}" icon="fas fa-users" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Active" text="{{ $summary['active'] }}" icon="fas fa-user-check" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="On Leave" text="{{ $summary['on_leave'] }}" icon="fas fa-plane-departure" theme="warning"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Missing Contact" text="{{ $summary['incomplete_contact'] }}" icon="fas fa-address-card" theme="danger"/>
        </div>
    </div>

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="employee-create-panel">
        <x-adminlte-card title="Add Employee" icon="fas fa-user-plus" theme="success">
            <form method="POST" action="{{ route('hrm.employees.store') }}">
                @include('hrm.employees._form')
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save mr-1"></i> Save Employee
                    </button>
                </div>
            </form>
        </x-adminlte-card>
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Employee Records" icon="fas fa-users" theme="primary">
                <form method="GET" action="{{ route('hrm.employees.index') }}" class="employee-filter-bar mb-3">
                    <div class="row">
                        <div class="col-md-6">
                            <x-adminlte-input name="search" placeholder="Search code, name, email, or phone" value="{{ $search }}" igroup-size="sm">
                                <x-slot name="prependSlot">
                                    <div class="input-group-text"><i class="fas fa-search"></i></div>
                                </x-slot>
                            </x-adminlte-input>
                        </div>
                        <div class="col-md-4">
                            <x-adminlte-select name="status" igroup-size="sm">
                                <option value="">All statuses</option>
                                @foreach($statuses as $employeeStatus)
                                    <option value="{{ $employeeStatus }}" @selected($status === $employeeStatus)>{{ $employeeStatus }}</option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary btn-sm btn-block" type="submit">
                                <i class="fas fa-filter mr-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover employee-record-table mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Assignment</th>
                                <th>Contact</th>
                                <th>Supervisor</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $employee)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="employee-avatar mr-3">{{ strtoupper(substr($employee->full_name, 0, 1)) }}</span>
                                            <div>
                                                <strong>{{ $employee->full_name }}</strong>
                                                <div class="text-muted small">{{ $employee->employee_code }}</div>
                                                @if($employee->national_id_passport)
                                                    <div class="text-muted small">ID: {{ $employee->national_id_passport }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>{{ $employee->department->name ?? 'Unassigned' }}</strong>
                                        <div class="text-muted small">{{ $employee->position->title ?? 'No position' }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $employee->email ?: 'No email' }}</div>
                                        <div class="text-muted small">{{ $employee->phone ?: 'No phone' }}</div>
                                    </td>
                                    <td>
                                        {{ $employee->supervisor->full_name ?? 'Not assigned' }}
                                        @if($employee->emergency_contact)
                                            <div class="text-muted small">Emergency: {{ $employee->emergency_contact }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $employee->employment_status === 'Active' ? 'success' : 'secondary' }}">
                                            {{ $employee->employment_status }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('hrm.employees.edit', $employee) }}" class="btn btn-xs btn-outline-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="{{ route('hrm.documents.index', ['employee_id' => $employee->id]) }}" class="btn btn-xs btn-outline-secondary">
                                            <i class="fas fa-folder-open"></i> Docs
                                        </a>
                                        <a href="{{ route('hrm.contracts.index', ['employee_id' => $employee->id]) }}" class="btn btn-xs btn-outline-secondary">
                                            <i class="fas fa-file-contract"></i> Contract
                                        </a>
                                        <form method="POST" action="{{ route('hrm.employees.destroy', $employee) }}" class="d-inline" onsubmit="return confirm('Deactivate this employee?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-xs btn-outline-danger" type="submit">
                                                <i class="fas fa-user-slash"></i> Deactivate
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No employees found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($employees->hasPages())
                    <div class="mt-3">
                        {{ $employees->links() }}
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>
@stop

@section('css')
    <style>
        .employee-filter-bar {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            padding: 1rem 1rem .25rem;
            background: #f8fafc;
        }

        .employee-record-table thead th {
            background: #eef1f7;
            border-bottom: 0;
            color: #5f6f8d;
            font-size: .78rem;
        }

        .employee-record-table td {
            vertical-align: middle;
        }

        .employee-avatar {
            align-items: center;
            background: #eef6ff;
            border: 1px solid #d8e8ff;
            border-radius: 50%;
            color: #2f80ed;
            display: inline-flex;
            font-weight: 700;
            height: 40px;
            justify-content: center;
            width: 40px;
        }

        .employee-form-section {
            border: 1px solid #e5e9f2;
            border-radius: 8px;
            margin-bottom: 1rem;
            padding: 1rem 1rem .25rem;
        }

        .employee-form-section-title {
            align-items: center;
            color: #52627d;
            display: flex;
            font-weight: 700;
            gap: .5rem;
            margin-bottom: .75rem;
        }
    </style>
@stop
