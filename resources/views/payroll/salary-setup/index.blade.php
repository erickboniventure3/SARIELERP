@extends('adminlte::page')

@section('title', 'Salary Setup')

@include('partials.ui-polish')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Salary Setup</h1>
            <span class="text-muted">Configure employee salary structures, recurring allowances, and deductions</span>
        </div>
        <div class="module-actions mt-2 mt-sm-0">
            <button type="button" class="btn btn-success btn-sm" data-toggle="collapse" data-target="#salary-forms-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="salary-forms-panel">
                <i class="fas fa-sliders-h mr-1"></i> Open Setup Forms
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
        <x-adminlte-alert theme="danger" title="Please review the payroll setup form" dismissable>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-adminlte-alert>
    @endif

    <div class="row">
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Active Salaries" text="{{ $summary['active_salaries'] }}" icon="fas fa-money-check-alt" theme="info"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Basic Total" text="{{ number_format((float) $summary['basic_total'], 2) }}" icon="fas fa-wallet" theme="success"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Allowances" text="{{ number_format((float) $summary['allowance_total'], 2) }}" icon="fas fa-plus-circle" theme="primary"/>
        </div>
        <div class="col-lg-3 col-6">
            <x-adminlte-info-box title="Statutory Rules" text="{{ $summary['statutory_count'] }}" icon="fas fa-scale-balanced" theme="danger"/>
        </div>
    </div>

    <div class="collapse module-panel {{ $errors->any() ? 'show' : '' }}" id="salary-forms-panel">
    <div class="row">
        <div class="col-lg-4">
            <x-adminlte-card title="Assign Salary" icon="fas fa-money-check-alt" theme="success">
                <form method="POST" action="{{ route('payroll.salary-setup.salary.store') }}">
                    @csrf
                    <x-adminlte-select name="employee_id" label="Employee" required>
                        <option value="">Select employee</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
                                {{ $employee->full_name }} ({{ $employee->employee_code }})
                            </option>
                        @endforeach
                    </x-adminlte-select>

                    <div class="row">
                        <div class="col-md-7">
                            <x-adminlte-input name="basic_salary" label="Basic Salary" type="number" step="0.01" min="0" value="{{ old('basic_salary') }}" required/>
                        </div>
                        <div class="col-md-5">
                            <x-adminlte-select name="salary_grade" label="Grade">
                                <option value="">No grade</option>
                                @foreach($salaryGrades as $grade)
                                    <option value="{{ $grade->code }}" @selected(old('salary_grade') === $grade->code)>
                                        {{ $grade->code }}
                                    </option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                    </div>
                    @if($salaryGrades->isNotEmpty())
                        <div class="small text-muted mb-3">
                            @foreach($salaryGrades as $grade)
                                <div>{{ $grade->code }}: {{ $grade->currency }} {{ number_format((float) $grade->minimum_salary, 0) }} - {{ number_format((float) $grade->maximum_salary, 0) }}</div>
                            @endforeach
                        </div>
                    @endif

                    <x-adminlte-select name="payment_frequency" label="Frequency" required>
                        <option value="Monthly" @selected(old('payment_frequency', 'Monthly') === 'Monthly')>Monthly</option>
                    </x-adminlte-select>

                    <x-adminlte-input name="bank_name" label="Bank Name" value="{{ old('bank_name') }}"/>
                    <x-adminlte-input name="bank_account_number" label="Bank Account" value="{{ old('bank_account_number') }}"/>
                    <x-adminlte-input name="tax_identification_number" label="Tax ID" value="{{ old('tax_identification_number') }}"/>
                    <x-adminlte-input name="social_security_number" label="Social Security No." value="{{ old('social_security_number') }}"/>

                    <input type="hidden" name="is_active" value="0">
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="salary-is-active" checked>
                        <label class="custom-control-label" for="salary-is-active">Active</label>
                    </div>

                    <button type="submit" class="btn btn-success btn-block" @disabled($employees->isEmpty())>
                        <i class="fas fa-save mr-1"></i> Save Salary
                    </button>
                </form>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Recurring Allowance" icon="fas fa-plus-circle" theme="primary">
                <form method="POST" action="{{ route('payroll.salary-setup.allowances.store') }}">
                    @csrf
                    @include('payroll.salary-setup.partials.pay-item-form', [
                        'types' => $allowanceTypes,
                        'defaultName' => 'Transport Allowance',
                    ])
                    <button type="submit" class="btn btn-primary btn-block" @disabled($employees->isEmpty())>
                        <i class="fas fa-save mr-1"></i> Save Allowance
                    </button>
                </form>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Recurring Deduction" icon="fas fa-minus-circle" theme="danger">
                <form method="POST" action="{{ route('payroll.salary-setup.deductions.store') }}">
                    @csrf
                    @include('payroll.salary-setup.partials.pay-item-form', [
                        'types' => $deductionTypes,
                        'defaultName' => 'PAYE',
                    ])
                    <button type="submit" class="btn btn-danger btn-block" @disabled($employees->isEmpty())>
                        <i class="fas fa-save mr-1"></i> Save Deduction
                    </button>
                </form>
            </x-adminlte-card>
        </div>
    </div>
    </div>

    <x-adminlte-card title="Statutory & Organization Payroll Items" icon="fas fa-scale-balanced" theme="warning">
        <button type="button" class="btn btn-warning btn-sm mb-3" data-toggle="collapse" data-target="#statutory-item-panel" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="statutory-item-panel">
            <i class="fas fa-plus mr-1"></i> Add Statutory Item
        </button>

        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="statutory-item-panel">
            <form method="POST" action="{{ route('payroll.salary-setup.statutory-items.store') }}" class="border rounded p-3 mb-3">
                @csrf
                <div class="row">
                    <div class="col-md-3">
                        <x-adminlte-input name="name" label="Name" value="{{ old('name') }}" placeholder="PAYE, NSSF, WCF..." required/>
                    </div>
                    <div class="col-md-3">
                        <x-adminlte-select name="type" label="Type" required>
                            @foreach($statutoryTypes as $type)
                                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-3">
                        <x-adminlte-select name="calculation_type" label="Calculation" required>
                            @foreach($statutoryCalculationTypes as $type)
                                <option value="{{ $type }}" @selected(old('calculation_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </x-adminlte-select>
                    </div>
                    <div class="col-md-3">
                        <div class="row">
                            <div class="col-6">
                                <x-adminlte-input name="amount" label="Amount" type="number" min="0" step="0.01" value="{{ old('amount') }}"/>
                            </div>
                            <div class="col-6">
                                <x-adminlte-input name="rate" label="Rate %" type="number" min="0" max="100" step="0.0001" value="{{ old('rate') }}"/>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="is_active" value="0">
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="statutory-is-active" checked>
                    <label class="custom-control-label" for="statutory-is-active">Active</label>
                </div>
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-save mr-1"></i> Save Statutory Item
                </button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Calculation</th>
                        <th class="text-right">Value</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statutoryItems as $item)
                        <tr>
                            <td><strong>{{ $item->name }}</strong></td>
                            <td>{{ $item->type }}</td>
                            <td>{{ $item->calculation_type }}</td>
                            <td class="text-right">
                                @if($item->calculation_type === 'Fixed Amount')
                                    {{ number_format((float) $item->amount, 2) }}
                                @else
                                    {{ number_format((float) $item->rate, 4) }}%
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $item->is_active ? 'success' : 'secondary' }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('payroll.salary-setup.statutory-items.destroy', $item) }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No statutory payroll items configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-adminlte-card>

    <div class="row">
        <div class="col-lg-8">
            <x-adminlte-card title="Payroll Readiness" icon="fas fa-table" theme="primary">
                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Basic</th>
                                <th>Allowances</th>
                                <th>Deductions</th>
                                <th>Est. Net</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($salaryStructures as $salary)
                                @php
                                    $allowanceTotal = (float) ($allowanceTotals[$salary->employee_id] ?? 0);
                                    $deductionTotal = (float) ($deductionTotals[$salary->employee_id] ?? 0);
                                    $basicSalary = (float) $salary->basic_salary;
                                    $estimatedNet = $basicSalary + $allowanceTotal - $deductionTotal;
                                    $grade = $salary->salary_grade ? $salaryGradeLookup->get($salary->salary_grade) : null;
                                    $outsideRange = $grade && ($basicSalary < (float) $grade->minimum_salary || $basicSalary > (float) $grade->maximum_salary);
                                @endphp
                                <tr class="{{ $outsideRange ? 'table-warning' : '' }}">
                                    <td>
                                        <strong>{{ $salary->employee->full_name ?? 'Unknown employee' }}</strong>
                                        <div class="text-muted small">
                                            {{ $salary->employee->employee_code ?? '' }}
                                            @if($salary->salary_grade)
                                                &middot; Grade {{ $salary->salary_grade }}
                                            @endif
                                            @if($grade)
                                                <div>Range: {{ $grade->currency }} {{ number_format((float) $grade->minimum_salary, 0) }} - {{ number_format((float) $grade->maximum_salary, 0) }}</div>
                                            @endif
                                            @if($outsideRange)
                                                <div class="text-warning">Outside grade range</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ number_format($basicSalary, 2) }}</td>
                                    <td>{{ number_format($allowanceTotal, 2) }}</td>
                                    <td>{{ number_format($deductionTotal, 2) }}</td>
                                    <td><strong>{{ number_format($estimatedNet, 2) }}</strong></td>
                                    <td>
                                        <span class="badge badge-{{ $salary->is_active ? 'success' : 'secondary' }}">
                                            {{ $salary->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#salary-{{ $salary->id }}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No salary structures found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-adminlte-card>
        </div>

        <div class="col-lg-4">
            <x-adminlte-card title="Recurring Items" icon="fas fa-list" theme="info">
                <h6 class="text-muted text-uppercase">Allowances</h6>
                @include('payroll.salary-setup.partials.pay-item-list', [
                    'items' => $allowances,
                    'theme' => 'primary',
                    'deleteRoute' => 'payroll.salary-setup.allowances.destroy',
                ])

                <hr>

                <h6 class="text-muted text-uppercase">Deductions</h6>
                @include('payroll.salary-setup.partials.pay-item-list', [
                    'items' => $deductions,
                    'theme' => 'danger',
                    'deleteRoute' => 'payroll.salary-setup.deductions.destroy',
                ])
            </x-adminlte-card>
        </div>
    </div>

    @foreach($salaryStructures as $salary)
        <x-adminlte-modal id="salary-{{ $salary->id }}" title="Edit Salary Structure" theme="primary" icon="fas fa-money-check-alt">
            <form id="salary-form-{{ $salary->id }}" method="POST" action="{{ route('payroll.salary-setup.salary.update', $salary) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="employee_id" value="{{ $salary->employee_id }}">
                <x-adminlte-input name="employee_name" label="Employee" value="{{ $salary->employee->full_name ?? 'Unknown employee' }}" disabled/>
                <x-adminlte-input name="basic_salary" label="Basic Salary" type="number" step="0.01" min="0" value="{{ old('basic_salary', $salary->basic_salary) }}" required/>
                <x-adminlte-select name="salary_grade" label="Grade">
                    <option value="">No grade</option>
                    @foreach($salaryGrades as $grade)
                        <option value="{{ $grade->code }}" @selected(old('salary_grade', $salary->salary_grade) === $grade->code)>
                            {{ $grade->code }} - {{ $grade->name }}
                        </option>
                    @endforeach
                </x-adminlte-select>
                @if($salaryGrades->isNotEmpty())
                    <div class="small text-muted mb-3">
                        @foreach($salaryGrades as $grade)
                            <div>{{ $grade->code }}: {{ $grade->currency }} {{ number_format((float) $grade->minimum_salary, 0) }} - {{ number_format((float) $grade->maximum_salary, 0) }}</div>
                        @endforeach
                    </div>
                @endif
                <x-adminlte-select name="payment_frequency" label="Frequency" required>
                    <option value="Monthly" @selected(old('payment_frequency', $salary->payment_frequency) === 'Monthly')>Monthly</option>
                </x-adminlte-select>
                <x-adminlte-input name="bank_name" label="Bank Name" value="{{ old('bank_name', $salary->bank_name) }}"/>
                <x-adminlte-input name="bank_account_number" label="Bank Account" value="{{ old('bank_account_number', $salary->bank_account_number) }}"/>
                <x-adminlte-input name="tax_identification_number" label="Tax ID" value="{{ old('tax_identification_number', $salary->tax_identification_number) }}"/>
                <x-adminlte-input name="social_security_number" label="Social Security No." value="{{ old('social_security_number', $salary->social_security_number) }}"/>
                <input type="hidden" name="is_active" value="0">
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="salary-is-active-{{ $salary->id }}" @checked($salary->is_active)>
                    <label class="custom-control-label" for="salary-is-active-{{ $salary->id }}">Active</label>
                </div>
                <x-slot name="footerSlot">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" form="salary-form-{{ $salary->id }}" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Update Salary
                    </button>
                </x-slot>
            </form>
        </x-adminlte-modal>
    @endforeach
@stop
