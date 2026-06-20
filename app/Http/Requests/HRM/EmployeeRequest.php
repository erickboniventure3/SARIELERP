<?php

namespace App\Http\Requests\HRM;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('hrm.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = $this->organizationId();
        $employeeId = $this->route('employee')?->id;

        return [
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('organization_id', $organizationId),
            ],
            'position_id' => [
                'nullable',
                Rule::exists('positions', 'id')->where('organization_id', $organizationId),
            ],
            'duty_station_id' => [
                'nullable',
                Rule::exists('duty_stations', 'id')->where('organization_id', $organizationId),
            ],
            'supervisor_id' => array_filter([
                'nullable',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
                $employeeId ? Rule::notIn([$employeeId]) : null,
            ]),
            'employee_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_code')
                    ->where('organization_id', $organizationId)
                    ->ignore($employeeId),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['Female', 'Male', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('employees', 'email')
                    ->where('organization_id', $organizationId)
                    ->ignore($employeeId),
            ],
            'address' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'national_id_passport' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['required', Rule::in(['Active', 'On Leave', 'Suspended', 'Resigned', 'Terminated'])],
        ];
    }

    private function organizationId(): int
    {
        $user = $this->user();

        if ($user?->role === 'Super Admin') {
            return (int) $this->input('organization_id', $user->organization_id ?: 1);
        }

        return (int) ($user->organization_id ?? $this->input('organization_id', 1));
    }
}
