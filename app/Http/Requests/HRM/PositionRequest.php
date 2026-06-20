<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hrm.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where('organization_id', $organizationId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'grade' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ];
    }
}
