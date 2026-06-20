<x-adminlte-select name="employee_id" label="Employee" required>
    <option value="">Select employee</option>
    @foreach($employees as $employee)
        <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
            {{ $employee->full_name }} ({{ $employee->employee_code }})
        </option>
    @endforeach
</x-adminlte-select>

<x-adminlte-input name="name" label="Name" value="{{ old('name', $defaultName) }}" required/>

<div class="row">
    <div class="col-md-6">
        <x-adminlte-select name="type" label="Type" required>
            @foreach($types as $type)
                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
            @endforeach
        </x-adminlte-select>
    </div>
    <div class="col-md-6">
        <x-adminlte-input name="amount" label="Amount" type="number" step="0.01" min="0" value="{{ old('amount') }}" required/>
    </div>
</div>

<input type="hidden" name="is_recurring" value="0">
<div class="custom-control custom-checkbox mb-3">
    <input type="checkbox" name="is_recurring" value="1" class="custom-control-input" id="is-recurring-{{ Illuminate\Support\Str::slug($defaultName) }}" checked>
    <label class="custom-control-label" for="is-recurring-{{ Illuminate\Support\Str::slug($defaultName) }}">Recurring</label>
</div>
