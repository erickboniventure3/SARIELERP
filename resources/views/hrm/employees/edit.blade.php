@extends('adminlte::page')

@section('title', 'Edit Employee')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Edit Employee</h1>
            <span class="text-muted">{{ $employee->full_name }} ({{ $employee->employee_code }})</span>
        </div>
        <a href="{{ route('hrm.employees.index') }}" class="btn btn-outline-secondary btn-sm mt-2 mt-sm-0">
            <i class="fas fa-arrow-left mr-1"></i> Back to Employees
        </a>
    </div>
@stop

@section('content')
    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review the form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <x-adminlte-card title="Employee Details" icon="fas fa-user-edit" theme="primary">
        <form method="POST" action="{{ route('hrm.employees.update', $employee) }}">
            @include('hrm.employees._form', ['method' => 'PUT'])
            <div class="d-flex justify-content-end">
                <a href="{{ route('hrm.employees.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Update Employee
                </button>
            </div>
        </form>
    </x-adminlte-card>
@stop

@section('css')
    <style>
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
