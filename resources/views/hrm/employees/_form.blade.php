@csrf

@php($employee = $employee ?? null)

@if($method ?? false)
    @method($method)
@endif

<div class="employee-form-section">
    <div class="employee-form-section-title">
        <i class="fas fa-user-circle text-primary"></i>
        <span>Personal Information</span>
    </div>
    <div class="row">
        <div class="col-md-4">
            <x-adminlte-input name="employee_code" label="Employee Code" value="{{ old('employee_code', $employee->employee_code ?? '') }}" required/>
        </div>
        <div class="col-md-8">
            <x-adminlte-input name="full_name" label="Full Name" value="{{ old('full_name', $employee->full_name ?? '') }}" required/>
        </div>
        <div class="col-md-4">
            <x-adminlte-select name="gender" label="Gender">
                <option value="">Select gender</option>
                @foreach($genders as $gender)
                    <option value="{{ $gender }}" @selected(old('gender', $employee->gender ?? '') === $gender)>{{ $gender }}</option>
                @endforeach
            </x-adminlte-select>
        </div>
        <div class="col-md-4">
            <x-adminlte-input name="date_of_birth" label="Date of Birth" type="date" value="{{ old('date_of_birth', isset($employee?->date_of_birth) ? $employee->date_of_birth->format('Y-m-d') : '') }}"/>
        </div>
        <div class="col-md-4">
            <x-adminlte-input name="national_id_passport" label="National ID / Passport" value="{{ old('national_id_passport', $employee->national_id_passport ?? '') }}"/>
        </div>
    </div>
</div>

<div class="employee-form-section">
    <div class="employee-form-section-title">
        <i class="fas fa-briefcase text-success"></i>
        <span>Job Assignment</span>
    </div>
    <div class="row">
        <div class="col-md-4">
            <x-adminlte-select name="employment_status" label="Status" required>
                @foreach($statuses as $employeeStatus)
                    <option value="{{ $employeeStatus }}" @selected(old('employment_status', $employee->employment_status ?? 'Active') === $employeeStatus)>{{ $employeeStatus }}</option>
                @endforeach
            </x-adminlte-select>
        </div>
        <div class="col-md-4">
            <x-adminlte-select name="department_id" label="Department">
                <option value="">Unassigned</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" @selected((int) old('department_id', $employee->department_id ?? 0) === $department->id)>
                        {{ $department->name }}
                    </option>
                @endforeach
            </x-adminlte-select>
        </div>
        <div class="col-md-4">
            <x-adminlte-select name="position_id" label="Position">
                <option value="">Unassigned</option>
                @foreach($positions as $position)
                    <option value="{{ $position->id }}" @selected((int) old('position_id', $employee->position_id ?? 0) === $position->id)>
                        {{ $position->title }}{{ $position->department ? ' - '.$position->department->name : '' }}
                    </option>
                @endforeach
            </x-adminlte-select>
        </div>
        <div class="col-md-6">
            <x-adminlte-select name="supervisor_id" label="Supervisor">
                <option value="">No supervisor</option>
                @foreach($supervisors as $supervisor)
                    <option value="{{ $supervisor->id }}" @selected((int) old('supervisor_id', $employee->supervisor_id ?? 0) === $supervisor->id)>
                        {{ $supervisor->full_name }} ({{ $supervisor->employee_code }})
                    </option>
                @endforeach
            </x-adminlte-select>
        </div>
    </div>
</div>

<div class="employee-form-section">
    <div class="employee-form-section-title">
        <i class="fas fa-address-book text-info"></i>
        <span>Contact & Emergency</span>
    </div>
    <div class="row">
        <div class="col-md-6">
            <x-adminlte-input name="email" label="Email" type="email" value="{{ old('email', $employee->email ?? '') }}"/>
        </div>
        <div class="col-md-6">
            <x-adminlte-input name="phone" label="Phone" value="{{ old('phone', $employee->phone ?? '') }}"/>
        </div>
        <div class="col-md-12">
            <x-adminlte-input name="emergency_contact" label="Emergency Contact" value="{{ old('emergency_contact', $employee->emergency_contact ?? '') }}"/>
        </div>
        <div class="col-md-12">
            <x-adminlte-textarea name="address" label="Address" rows="2">{{ old('address', $employee->address ?? '') }}</x-adminlte-textarea>
        </div>
    </div>
</div>
