<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payroll.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'name' => ['required', 'string', 'max:255'],
            'period_start' => [
                'required',
                'date',
                Rule::unique('payroll_periods', 'period_start')
                    ->where('organization_id', $organizationId)
                    ->where('period_end', $this->input('period_end')),
            ],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'status' => ['required', Rule::in(['Open', 'Closed'])],
        ];
    }
}
