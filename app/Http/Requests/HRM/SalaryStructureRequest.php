<?php

namespace App\Http\Requests\HRM;

use App\Models\HRM\SalaryGrade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalaryStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payroll.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'salary_grade' => [
                'nullable',
                'string',
                'max:50',
                Rule::exists('salary_grades', 'code')->where('organization_id', $organizationId),
            ],
            'payment_frequency' => ['required', 'in:Monthly'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'tax_identification_number' => ['nullable', 'string', 'max:100'],
            'social_security_number' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || blank($this->input('salary_grade'))) {
                    return;
                }

                $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));
                $grade = SalaryGrade::query()
                    ->where('organization_id', $organizationId)
                    ->where('code', $this->input('salary_grade'))
                    ->first();

                if (! $grade) {
                    return;
                }

                $basicSalary = (float) $this->input('basic_salary');
                $minimum = (float) $grade->minimum_salary;
                $maximum = (float) $grade->maximum_salary;

                if ($basicSalary < $minimum || $basicSalary > $maximum) {
                    $validator->errors()->add(
                        'basic_salary',
                        "Basic salary must be within grade {$grade->code} range: {$grade->currency} ".number_format($minimum, 2).' - '.number_format($maximum, 2).'.'
                    );
                }
            },
        ];
    }
}
