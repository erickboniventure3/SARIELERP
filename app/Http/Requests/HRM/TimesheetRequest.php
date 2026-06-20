<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TimesheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hrm.timesheets.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'entries' => ['array'],
            'entries.*.work_date' => ['required_with:entries', 'date'],
            'entries.*.project' => ['required_with:entries', 'string', 'max:255'],
            'entries.*.activity' => ['required_with:entries', 'string', 'max:255'],
            'entries.*.hours_worked' => ['required_with:entries', 'numeric', 'min:0.25', 'max:24'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->filled(['period_start', 'period_end'])) {
                return;
            }

            $start = Carbon::parse($this->input('period_start'));
            $end = Carbon::parse($this->input('period_end'));

            if ($start->diffInDays($end) !== 6) {
                $validator->errors()->add('period_end', 'Timesheet period must be exactly one week.');
            }
        });
    }
}
