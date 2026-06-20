@php($contract = $contract ?? null)

<x-adminlte-select name="employee_id" label="Employee" required>
    <option value="">Select employee</option>
    @foreach($employees as $employee)
        <option value="{{ $employee->id }}" @selected((int) old('employee_id', $contract->employee_id ?? 0) === $employee->id)>
            {{ $employee->full_name }} ({{ $employee->employee_code }})
        </option>
    @endforeach
</x-adminlte-select>

<div class="row">
    <div class="col-md-6">
        <x-adminlte-input name="start_date" label="Start Date" type="date" value="{{ old('start_date', $contract?->start_date?->toDateString()) }}" required/>
    </div>
    <div class="col-md-6">
        <x-adminlte-input name="end_date" label="End Date" type="date" value="{{ old('end_date', $contract?->end_date?->toDateString()) }}" required/>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <x-adminlte-select name="status" label="Status" required>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $contract->status ?? 'Draft') === $status)>{{ $status }}</option>
            @endforeach
        </x-adminlte-select>
    </div>
    <div class="col-md-6">
        <x-adminlte-input name="renewal_reminder_at" label="Renewal Reminder" type="date" value="{{ old('renewal_reminder_at', $contract?->renewal_reminder_at?->toDateString()) }}"/>
    </div>
</div>

<x-adminlte-input-file name="signed_contract_file" label="Signed Contract" placeholder="Choose a PDF, Word document, or image">
    <x-slot name="prependSlot">
        <div class="input-group-text"><i class="fas fa-paperclip"></i></div>
    </x-slot>
</x-adminlte-input-file>

@if($contract?->signed_contract_path)
    <div class="mb-3">
        <span class="text-muted small">Current file:</span>
        <a href="{{ url('storage/'.$contract->signed_contract_path) }}" target="_blank" rel="noopener">
            {{ basename($contract->signed_contract_path) }}
        </a>
    </div>
@endif
