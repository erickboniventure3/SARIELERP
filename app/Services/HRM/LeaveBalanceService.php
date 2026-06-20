<?php

namespace App\Services\HRM;

use App\Models\HRM\LeaveBalance;
use App\Models\HRM\LeaveRequest;

class LeaveBalanceService
{
    public function applyUsage(LeaveRequest $leaveRequest): void
    {
        $balance = $this->balanceFor($leaveRequest);
        $balance->increment('used_days', (float) $leaveRequest->days_requested);
    }

    public function reverseUsage(LeaveRequest $leaveRequest): void
    {
        $balance = $this->balanceFor($leaveRequest);

        $balance->update([
            'used_days' => max(0, (float) $balance->used_days - (float) $leaveRequest->days_requested),
        ]);
    }

    public function balanceFor(LeaveRequest $leaveRequest): LeaveBalance
    {
        $leaveType = $leaveRequest->leaveType;

        return LeaveBalance::firstOrCreate(
            [
                'organization_id' => $leaveRequest->organization_id,
                'employee_id' => $leaveRequest->employee_id,
                'leave_type_id' => $leaveRequest->leave_type_id,
                'year' => $leaveRequest->start_date->year,
            ],
            [
                'allocated_days' => $leaveType?->default_days ?? 0,
                'used_days' => 0,
            ]
        );
    }
}
