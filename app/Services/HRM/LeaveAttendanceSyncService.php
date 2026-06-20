<?php

namespace App\Services\HRM;

use App\Models\HRM\AttendanceRecord;
use App\Models\HRM\LeaveRequest;

class LeaveAttendanceSyncService
{
    public function __construct(private readonly LeaveDayCalculator $leaveDayCalculator)
    {
    }

    public function syncApprovedLeave(LeaveRequest $leaveRequest): void
    {
        $syncNote = $this->syncNote($leaveRequest);

        for ($date = $leaveRequest->start_date->copy(); $date->lte($leaveRequest->end_date); $date->addDay()) {
            if (! $this->leaveDayCalculator->isWorkingDay($leaveRequest->organization_id, $date)) {
                continue;
            }

            $record = AttendanceRecord::firstOrNew([
                'employee_id' => $leaveRequest->employee_id,
                'attendance_date' => $date->toDateString(),
            ]);

            if ($record->exists && ! $this->canUpdate($record, $leaveRequest)) {
                continue;
            }

            $record->fill([
                'organization_id' => $leaveRequest->organization_id,
                'clock_in' => null,
                'clock_out' => null,
                'status' => 'On Leave',
                'notes' => $syncNote,
            ]);
            $record->save();
        }
    }

    public function removeSyncedLeave(LeaveRequest $leaveRequest): void
    {
        AttendanceRecord::query()
            ->where('organization_id', $leaveRequest->organization_id)
            ->where('employee_id', $leaveRequest->employee_id)
            ->whereBetween('attendance_date', [
                $leaveRequest->start_date->toDateString(),
                $leaveRequest->end_date->toDateString(),
            ])
            ->where('notes', $this->syncNote($leaveRequest))
            ->delete();
    }

    private function canUpdate(AttendanceRecord $record, LeaveRequest $leaveRequest): bool
    {
        return $record->notes === $this->syncNote($leaveRequest)
            || ($record->status === 'On Leave' && blank($record->clock_in) && blank($record->clock_out) && blank($record->notes));
    }

    private function syncNote(LeaveRequest $leaveRequest): string
    {
        return "Auto-synced from approved leave request #{$leaveRequest->id}";
    }
}
