<?php

namespace App\Services\HRM;

use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;
use App\Models\HRM\LeaveType;
use Illuminate\Validation\ValidationException;

class LeaveApprovalGuardService
{
    public function __construct(private readonly LeaveDayCalculator $leaveDayCalculator)
    {
    }

    public function ensureCanApprove(LeaveRequest $leaveRequest): void
    {
        $this->ensureNoOverlap($leaveRequest);
        $this->ensureEnoughBalance($leaveRequest);
        $this->ensureRequestedDaysFitRange($leaveRequest);
    }

    private function ensureNoOverlap(LeaveRequest $leaveRequest): void
    {
        $hasOverlap = LeaveRequest::query()
            ->where('organization_id', $leaveRequest->organization_id)
            ->where('employee_id', $leaveRequest->employee_id)
            ->whereIn('status', ['Draft', 'Submitted', 'Supervisor Approved', 'Approved'])
            ->whereKeyNot($leaveRequest->id)
            ->whereDate('start_date', '<=', $leaveRequest->end_date->toDateString())
            ->whereDate('end_date', '>=', $leaveRequest->start_date->toDateString())
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'start_date' => 'This employee already has a draft, submitted, or approved leave request overlapping these dates.',
            ]);
        }
    }

    private function ensureEnoughBalance(LeaveRequest $leaveRequest): void
    {
        $remainingDays = $this->remainingDays($leaveRequest);

        if ((float) $leaveRequest->days_requested > $remainingDays) {
            throw ValidationException::withMessages([
                'days_requested' => "Requested leave exceeds the remaining balance of {$remainingDays} days.",
            ]);
        }
    }

    private function ensureRequestedDaysFitRange(LeaveRequest $leaveRequest): void
    {
        $workingDays = $this->leaveDayCalculator->workingDays(
            $leaveRequest->organization_id,
            $leaveRequest->start_date,
            $leaveRequest->end_date
        );

        if ($workingDays < 1) {
            throw ValidationException::withMessages([
                'start_date' => 'The selected leave period has no working days after weekends and configured holidays are excluded.',
            ]);
        }

        if ((float) $leaveRequest->days_requested > $workingDays) {
            throw ValidationException::withMessages([
                'days_requested' => "Requested leave days cannot exceed {$workingDays} working days after weekends and configured holidays are excluded.",
            ]);
        }
    }

    private function remainingDays(LeaveRequest $leaveRequest): float
    {
        $balance = LeaveBalance::query()
            ->where('organization_id', $leaveRequest->organization_id)
            ->where('employee_id', $leaveRequest->employee_id)
            ->where('leave_type_id', $leaveRequest->leave_type_id)
            ->where('year', $leaveRequest->start_date->year)
            ->first();

        if ($balance) {
            return (float) $balance->remaining_days;
        }

        $leaveType = $leaveRequest->leaveType
            ?? LeaveType::query()
                ->where('organization_id', $leaveRequest->organization_id)
                ->whereKey($leaveRequest->leave_type_id)
                ->first();

        return (float) ($leaveType?->default_days ?? 0);
    }
}
