<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hrm.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', Rule::in(['Draft', 'Active', 'Expired', 'Renewed', 'Terminated'])],
            'signed_contract_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
            'renewal_reminder_at' => ['nullable', 'date', 'before_or_equal:end_date'],
        ];
    }
}
