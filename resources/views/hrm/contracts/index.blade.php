@extends('adminlte::page')

@section('title', 'Contracts')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Contracts</h1>
            <span class="text-muted">Track employment contracts, signed files, and renewal reminders</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#contract-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="contract-create-panel">
                <i class="fas fa-file-signature mr-1"></i> New Contract
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chart-line mr-1"></i> Reports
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
        <x-adminlte-alert theme="danger" title="Please review the contract form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Contracts" text="{{ $summary['total'] }}" icon="fas fa-file-contract" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Active" text="{{ $summary['active'] }}" icon="fas fa-check-circle" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Expiring Soon" text="{{ $summary['expiring_soon'] }}" icon="fas fa-bell" theme="warning"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Expired" text="{{ $summary['expired'] }}" icon="fas fa-times-circle" theme="danger"/>
        </div>
    </div>

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="contract-create-panel">
        <x-adminlte-card title="New Contract" icon="fas fa-file-signature" theme="success">
            <form method="POST" action="{{ route('hrm.contracts.store') }}" enctype="multipart/form-data">
                @csrf
                @include('hrm.contracts.partials.form')
                <button type="submit" class="btn btn-success" @disabled($employees->isEmpty())>
                    <i class="fas fa-save mr-1"></i> Save Contract
                </button>
            </form>
        </x-adminlte-card>
    </div>

    <div class="row">
        <div class="col-12">
            <x-adminlte-card title="Contract Register" icon="fas fa-list" theme="primary">
                <form method="GET" action="{{ route('hrm.contracts.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-5">
                            <x-adminlte-select name="employee_id" igroup-size="sm">
                                <option value="">All employees</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected($selectedEmployeeId === $employee->id)>
                                        {{ $employee->full_name }} ({{ $employee->employee_code }})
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
                                <th>Dates</th>
                                <th>Status</th>
                                <th>Reminder</th>
                                <th>Signed File</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($contracts as $contract)
                                @php
                                    $expiringSoon = in_array($contract->status, ['Active', 'Draft'], true)
                                        && $contract->end_date->between(now()->startOfDay(), now()->addDays(60)->endOfDay());
                                @endphp
                                <tr class="{{ $expiringSoon ? 'table-warning' : '' }}">
                                    <td>
                                        <strong>{{ $contract->employee->full_name ?? 'Unknown employee' }}</strong>
                                        <div class="text-muted small">
                                            {{ $contract->employee->employee_code ?? '' }}
                                            @if($contract->employee?->department)
                                                &middot; {{ $contract->employee->department->name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        {{ $contract->start_date->format('M d, Y') }}
                                        <div class="text-muted small">to {{ $contract->end_date->format('M d, Y') }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $contract->status === 'Active' ? 'success' : ($contract->status === 'Expired' ? 'danger' : 'info') }}">
                                            {{ $contract->status }}
                                        </span>
                                        @if($expiringSoon)
                                            <div class="text-warning small">Expires soon</div>
                                        @endif
                                    </td>
                                    <td>{{ $contract->renewal_reminder_at?->format('M d, Y') ?: '-' }}</td>
                                    <td>
                                        @if($contract->signed_contract_path)
                                            <a href="{{ url('storage/'.$contract->signed_contract_path) }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                <i class="fas fa-paperclip"></i> Open
                                            </a>
                                        @else
                                            <span class="badge badge-secondary">Not linked</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#contract-{{ $contract->id }}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No contracts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($contracts->hasPages())
                    <div class="mt-3">
                        {{ $contracts->links() }}
                    </div>
                @endif
            </x-adminlte-card>
        </div>
    </div>

    @foreach($contracts as $contract)
        <x-adminlte-modal id="contract-{{ $contract->id }}" title="Edit Contract" theme="primary" icon="fas fa-file-contract">
            <form id="contract-form-{{ $contract->id }}" method="POST" action="{{ route('hrm.contracts.update', $contract) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('hrm.contracts.partials.form', ['contract' => $contract])
                <x-slot name="footerSlot">
                    <button type="submit" form="contract-delete-{{ $contract->id }}" class="btn btn-outline-danger mr-auto" onclick="return confirm('Delete this contract and its signed file?');">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="contract-form-{{ $contract->id }}" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Update Contract
                    </button>
                </x-slot>
            </form>
            <form id="contract-delete-{{ $contract->id }}" method="POST" action="{{ route('hrm.contracts.destroy', $contract) }}">
                @csrf
                @method('DELETE')
            </form>
        </x-adminlte-modal>
    @endforeach
@stop
