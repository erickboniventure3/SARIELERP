<?php

namespace App\Http\Requests\HRM;

use App\Models\HRM\LeaveBalance;
use App\Models\HRM\Employee;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\LeaveType;
use App\Services\HRM\LeaveDayCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeaveRequestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->user()?->role !== 'Employee') {
            return;
        }

        $employee = Employee::query()
            ->where('organization_id', $this->organizationId())
            ->where('email', $this->user()->email)
            ->first();

        if (! $employee) {
            return;
        }

        $this->merge([
            'employee_id' => $employee->id,
            'supervisor_id' => $employee->supervisor_id,
            'status' => 'Submitted',
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('hrm.leave.request') ?? false;
    }

    public function rules(): array
    {
        $organizationId = (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));

        return [
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'leave_type_id' => [
                'required',
                Rule::exists('leave_types', 'id')->where('organization_id', $organizationId),
            ],
            'supervisor_id' => [
                'nullable',
                Rule::exists('employees', 'id')->where('organization_id', $organizationId),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'days_requested' => ['required', 'numeric', 'min:0.5'],
            'reason' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['Draft', 'Submitted'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateDateRange($validator);
                $this->validateOverlappingRequests($validator);
                $this->validateApprovedBalance($validator);
            },
        ];
    }

    private function validateDateRange(Validator $validator): void
    {
        $startDate = Carbon::parse($this->input('start_date'));
        $endDate = Carbon::parse($this->input('end_date'));
        $workingDays = app(LeaveDayCalculator::class)
            ->workingDays($this->organizationId(), $startDate, $endDate);
        $requestedDays = (float) $this->input('days_requested');

        if ($workingDays < 1) {
            $validator->errors()->add('start_date', 'The selected leave period has no working days after weekends and configured holidays are excluded.');
            return;
        }

        if ($requestedDays > $workingDays) {
            $validator->errors()->add('days_requested', "Requested leave days cannot exceed {$workingDays} working days after weekends and configured holidays are excluded.");
        }
    }

    private function validateOverlappingRequests(Validator $validator): void
    {
        if (! $this->hasBlockingOverlap()) {
            return;
        }

        $validator->errors()->add('start_date', 'This employee already has a draft, submitted, or approved leave request overlapping these dates.');
    }

    private function validateApprovedBalance(Validator $validator): void
    {
        if ($this->input('status') !== 'Approved') {
            return;
        }

        $remainingDays = $this->remainingDays();
        $requestedDays = (float) $this->input('days_requested');

        if ($requestedDays > $remainingDays) {
            $validator->errors()->add('days_requested', "Requested leave exceeds the remaining balance of {$remainingDays} days.");
        }
    }

    private function hasBlockingOverlap(?int $ignoreLeaveRequestId = null): bool
    {
        return LeaveRequest::query()
            ->where('organization_id', $this->organizationId())
            ->where('employee_id', (int) $this->input('employee_id'))
            ->whereIn('status', ['Draft', 'Submitted', 'Supervisor Approved', 'Approved'])
            ->when($ignoreLeaveRequestId, fn ($query) => $query->whereKeyNot($ignoreLeaveRequestId))
            ->whereDate('start_date', '<=', Carbon::parse($this->input('end_date'))->toDateString())
            ->whereDate('end_date', '>=', Carbon::parse($this->input('start_date'))->toDateString())
            ->exists();
    }

    private function remainingDays(): float
    {
        $year = Carbon::parse($this->input('start_date'))->year;
        $balance = LeaveBalance::query()
            ->where('organization_id', $this->organizationId())
            ->where('employee_id', (int) $this->input('employee_id'))
            ->where('leave_type_id', (int) $this->input('leave_type_id'))
            ->where('year', $year)
            ->first();

        if ($balance) {
            return (float) $balance->remaining_days;
        }

        $leaveType = LeaveType::query()
            ->where('organization_id', $this->organizationId())
            ->whereKey((int) $this->input('leave_type_id'))
            ->first();

        return (float) ($leaveType?->default_days ?? 0);
    }

    private function organizationId(): int
    {
        return (int) ($this->user()->organization_id ?? $this->input('organization_id', 1));
    }
}
