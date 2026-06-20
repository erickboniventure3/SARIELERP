@extends('adminlte::page')

@section('title', 'HR Configuration')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">HR Configuration</h1>
            <span class="text-muted">Leave rules, company calendar, holidays, salary grades, and advance policy</span>
        </div>
        <a href="{{ route('hrm.structure.index') }}" class="btn btn-outline-primary btn-sm mt-2 mt-sm-0">
            <i class="fas fa-sitemap mr-1"></i> Structure
        </a>
    </div>
@stop

@section('content')
    @if(session('success'))
        <x-adminlte-alert theme="success" title="Done" dismissable>
            {{ session('success') }}
        </x-adminlte-alert>
    @endif

    @if($errors->any())
        <x-adminlte-alert theme="danger" title="Please review the configuration form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-lg-4">
            <x-adminlte-card title="Leave Types & Entitlements" icon="fas fa-calendar-check" theme="success">
                <button type="button" class="btn btn-success btn-sm mb-3" data-toggle="collapse" data-target="#leave-type-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="leave-type-create-panel">
                    <i class="fas fa-plus mr-1"></i> Add Leave Type
                </button>

                <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="leave-type-create-panel">
                    <form method="POST" action="{{ route('hrm.configuration.leave-types.store') }}" class="mb-3">
                        @csrf
                        <x-adminlte-input name="name" label="Leave Type" value="{{ old('name') }}" required/>
                        <x-adminlte-input name="default_days" label="Default Entitlement Days" type="number" min="0" max="365" value="{{ old('default_days') }}" required/>
                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fas fa-save mr-1"></i> Save Leave Type
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th class="text-right">Days</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaveTypes as $leaveType)
                                <tr>
                                    <td>{{ $leaveType->name }}</td>
                                    <td class="text-right">{{ $leaveType->default_days }}</td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#leave-type-{{ $leaveType->id }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No leave types configured.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Company Calendar & Holidays" icon="fas fa-calendar-alt" theme="warning">
                <button type="button" class="btn btn-warning btn-sm mb-3" data-toggle="collapse" data-target="#holiday-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="holiday-create-panel">
                    <i class="fas fa-plus mr-1"></i> Add Holiday
                </button>

                <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="holiday-create-panel">
                    <form method="POST" action="{{ route('hrm.configuration.holidays.store') }}" class="mb-3">
                        @csrf
                        <x-adminlte-input name="name" label="Holiday Name" value="{{ old('name') }}" required/>
                        <x-adminlte-input name="holiday_date" label="Date" type="date" value="{{ old('holiday_date') }}" required/>
                        <x-adminlte-textarea name="description" label="Description" rows="2">{{ old('description') }}</x-adminlte-textarea>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" name="is_recurring" value="1" class="custom-control-input" id="holiday-recurring" @checked(old('is_recurring'))>
                            <label class="custom-control-label" for="holiday-recurring">Repeats every year</label>
                        </div>
                        <button type="submit" class="btn btn-warning btn-block">
                            <i class="fas fa-save mr-1"></i> Save Holiday
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Holiday</th>
                                <th>Date</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($holidays as $holiday)
                                <tr>
                                    <td>
                                        {{ $holiday->name }}
                                        @if($holiday->is_recurring)
                                            <span class="badge badge-info">Annual</span>
                                        @endif
                                    </td>
                                    <td>{{ $holiday->holiday_date->format('M d, Y') }}</td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#holiday-{{ $holiday->id }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No holidays configured.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Salary Grades" icon="fas fa-layer-group" theme="primary">
                <button type="button" class="btn btn-primary btn-sm mb-3" data-toggle="collapse" data-target="#salary-grade-create-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="salary-grade-create-panel">
                    <i class="fas fa-plus mr-1"></i> Add Salary Grade
                </button>

                <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="salary-grade-create-panel">
                    <form method="POST" action="{{ route('hrm.configuration.salary-grades.store') }}" class="mb-3">
                        @csrf
                        <div class="row">
                            <div class="col-md-5">
                                <x-adminlte-input name="code" label="Code" value="{{ old('code') }}" required/>
                            </div>
                            <div class="col-md-7">
                                <x-adminlte-input name="name" label="Name" value="{{ old('name') }}" required/>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <x-adminlte-input name="minimum_salary" label="Minimum" type="number" step="0.01" min="0" value="{{ old('minimum_salary') }}" required/>
                            </div>
                            <div class="col-md-6">
                                <x-adminlte-input name="maximum_salary" label="Maximum" type="number" step="0.01" min="0" value="{{ old('maximum_salary') }}" required/>
                            </div>
                        </div>
                        <x-adminlte-select name="currency" label="Currency" required>
                            @foreach($currencies as $currency)
                                <option value="{{ $currency }}" @selected(old('currency', 'TZS') === $currency)>{{ $currency }}</option>
                            @endforeach
                        </x-adminlte-select>
                        <x-adminlte-textarea name="description" label="Description" rows="2">{{ old('description') }}</x-adminlte-textarea>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-save mr-1"></i> Save Grade
                        </button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Grade</th>
                                <th class="text-right">Range</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($salaryGrades as $salaryGrade)
                                <tr>
                                    <td>
                                        <strong>{{ $salaryGrade->code }}</strong>
                                        <div class="text-muted small">{{ $salaryGrade->name }}</div>
                                    </td>
                                    <td class="text-right">
                                        {{ $salaryGrade->currency }}
                                        {{ number_format((float) $salaryGrade->minimum_salary, 0) }} -
                                        {{ number_format((float) $salaryGrade->maximum_salary, 0) }}
                                    </td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#salary-grade-{{ $salaryGrade->id }}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No salary grades configured.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>
    </div>

    <x-adminlte-card title="Advance Request Policy" icon="fas fa-hand-holding-usd" theme="teal">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
            <div>
                <span class="badge badge-info mr-1">{{ count($advancePolicy->categories ?? []) }} Categories</span>
                <span class="badge badge-{{ $advancePolicy->maximum_amount ? 'warning' : 'secondary' }} mr-1">
                    Max {{ $advancePolicy->maximum_amount ? number_format((float) $advancePolicy->maximum_amount, 2) : 'Not capped' }}
                </span>
                <span class="badge badge-primary mr-1">{{ $advancePolicy->default_retirement_days }} retirement days</span>
                @if($advancePolicy->require_project)
                    <span class="badge badge-success mr-1">Project required</span>
                @endif
                @if($advancePolicy->block_when_overdue)
                    <span class="badge badge-danger mr-1">Blocks overdue</span>
                @endif
                @if($advancePolicy->require_evidence_for_retirement)
                    <span class="badge badge-dark mr-1">Evidence required</span>
                @endif
            </div>
            <button type="button" class="btn btn-teal btn-sm mt-2 mt-sm-0" data-toggle="collapse" data-target="#advance-policy-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="advance-policy-panel">
                <i class="fas fa-sliders-h mr-1"></i> Configure Policy
            </button>
        </div>

        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="advance-policy-panel">
            <form method="POST" action="{{ route('hrm.configuration.advance-policy.update') }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-4">
                        <x-adminlte-textarea name="categories" label="Categories" rows="7" required>{{ old('categories', implode("\n", $advancePolicy->categories ?? [])) }}</x-adminlte-textarea>
                    </div>
                    <div class="col-md-4">
                        <x-adminlte-input name="maximum_amount" label="Maximum Request Amount" type="number" min="1" step="0.01" value="{{ old('maximum_amount', $advancePolicy->maximum_amount) }}"/>
                        <x-adminlte-input name="default_retirement_days" label="Default Retirement Days" type="number" min="1" max="365" value="{{ old('default_retirement_days', $advancePolicy->default_retirement_days) }}" required/>
                    </div>
                    <div class="col-md-4">
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" name="require_project" value="1" class="custom-control-input" id="advance-require-project" @checked(old('require_project', $advancePolicy->require_project))>
                            <label class="custom-control-label" for="advance-require-project">Require project / grant code</label>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" name="block_when_overdue" value="1" class="custom-control-input" id="advance-block-overdue" @checked(old('block_when_overdue', $advancePolicy->block_when_overdue))>
                            <label class="custom-control-label" for="advance-block-overdue">Block new requests when employee has overdue unretired advances</label>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" name="require_evidence_for_retirement" value="1" class="custom-control-input" id="advance-require-evidence" @checked(old('require_evidence_for_retirement', $advancePolicy->require_evidence_for_retirement))>
                            <label class="custom-control-label" for="advance-require-evidence">Require evidence before full retirement</label>
                        </div>
                        <button type="submit" class="btn btn-teal btn-block">
                            <i class="fas fa-save mr-1"></i> Save Advance Policy
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </x-adminlte-card>

    @foreach($leaveTypes as $leaveType)
        <x-adminlte-modal id="leave-type-{{ $leaveType->id }}" title="Edit Leave Type" theme="success" icon="fas fa-calendar-check">
            <form id="leave-type-form-{{ $leaveType->id }}" method="POST" action="{{ route('hrm.configuration.leave-types.update', $leaveType) }}">
                @csrf
                @method('PUT')
                <x-adminlte-input name="name" label="Leave Type" value="{{ $leaveType->name }}" required/>
                <x-adminlte-input name="default_days" label="Default Entitlement Days" type="number" min="0" max="365" value="{{ $leaveType->default_days }}" required/>
                <x-slot name="footerSlot">
                    <button type="submit" form="leave-type-delete-{{ $leaveType->id }}" class="btn btn-outline-danger mr-auto" onclick="return confirm('Delete this leave type? This only works if it is not used by balances or requests.');">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="leave-type-form-{{ $leaveType->id }}" class="btn btn-success">Update</button>
                </x-slot>
            </form>
            <form id="leave-type-delete-{{ $leaveType->id }}" method="POST" action="{{ route('hrm.configuration.leave-types.destroy', $leaveType) }}">
                @csrf
                @method('DELETE')
            </form>
        </x-adminlte-modal>
    @endforeach

    @foreach($holidays as $holiday)
        <x-adminlte-modal id="holiday-{{ $holiday->id }}" title="Edit Holiday" theme="warning" icon="fas fa-calendar-alt">
            <form id="holiday-form-{{ $holiday->id }}" method="POST" action="{{ route('hrm.configuration.holidays.update', $holiday) }}">
                @csrf
                @method('PUT')
                <x-adminlte-input name="name" label="Holiday Name" value="{{ $holiday->name }}" required/>
                <x-adminlte-input name="holiday_date" label="Date" type="date" value="{{ $holiday->holiday_date->toDateString() }}" required/>
                <x-adminlte-textarea name="description" label="Description" rows="2">{{ $holiday->description }}</x-adminlte-textarea>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" name="is_recurring" value="1" class="custom-control-input" id="holiday-recurring-{{ $holiday->id }}" @checked($holiday->is_recurring)>
                    <label class="custom-control-label" for="holiday-recurring-{{ $holiday->id }}">Repeats every year</label>
                </div>
                <x-slot name="footerSlot">
                    <button type="submit" form="holiday-delete-{{ $holiday->id }}" class="btn btn-outline-danger mr-auto" onclick="return confirm('Delete this holiday?');">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="holiday-form-{{ $holiday->id }}" class="btn btn-warning">Update</button>
                </x-slot>
            </form>
            <form id="holiday-delete-{{ $holiday->id }}" method="POST" action="{{ route('hrm.configuration.holidays.destroy', $holiday) }}">
                @csrf
                @method('DELETE')
            </form>
        </x-adminlte-modal>
    @endforeach

    @foreach($salaryGrades as $salaryGrade)
        <x-adminlte-modal id="salary-grade-{{ $salaryGrade->id }}" title="Edit Salary Grade" theme="primary" icon="fas fa-layer-group">
            <form id="salary-grade-form-{{ $salaryGrade->id }}" method="POST" action="{{ route('hrm.configuration.salary-grades.update', $salaryGrade) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-5">
                        <x-adminlte-input name="code" label="Code" value="{{ $salaryGrade->code }}" required/>
                    </div>
                    <div class="col-md-7">
                        <x-adminlte-input name="name" label="Name" value="{{ $salaryGrade->name }}" required/>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-input name="minimum_salary" label="Minimum" type="number" step="0.01" min="0" value="{{ $salaryGrade->minimum_salary }}" required/>
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="maximum_salary" label="Maximum" type="number" step="0.01" min="0" value="{{ $salaryGrade->maximum_salary }}" required/>
                    </div>
                </div>
                <x-adminlte-select name="currency" label="Currency" required>
                    @foreach($currencies as $currency)
                        <option value="{{ $currency }}" @selected($salaryGrade->currency === $currency)>{{ $currency }}</option>
                    @endforeach
                </x-adminlte-select>
                <x-adminlte-textarea name="description" label="Description" rows="2">{{ $salaryGrade->description }}</x-adminlte-textarea>
                <x-slot name="footerSlot">
                    <button type="submit" form="salary-grade-delete-{{ $salaryGrade->id }}" class="btn btn-outline-danger mr-auto" onclick="return confirm('Delete this salary grade?');">
                        <i class="fas fa-trash mr-1"></i> Delete
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="salary-grade-form-{{ $salaryGrade->id }}" class="btn btn-primary">Update</button>
                </x-slot>
            </form>
            <form id="salary-grade-delete-{{ $salaryGrade->id }}" method="POST" action="{{ route('hrm.configuration.salary-grades.destroy', $salaryGrade) }}">
                @csrf
                @method('DELETE')
            </form>
        </x-adminlte-modal>
    @endforeach
@stop
