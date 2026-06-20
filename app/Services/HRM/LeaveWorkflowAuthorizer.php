<?php

namespace App\Services\HRM;

use App\Models\HRM\Employee;
use App\Models\HRM\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class LeaveWorkflowAuthorizer
{
    public function applyVisibility(Builder $query, ?User $user): Builder
    {
        if ($this->canManageLeave($user)) {
            return $query;
        }

        $employee = $this->employeeFor($user);

        if (! $employee) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->isSupervisor($user)) {
            return $query->where(function (Builder $query) use ($employee) {
                $query->where('employee_id', $employee->id)
                    ->orWhere('supervisor_id', $employee->id);
            });
        }

        return $query->where('employee_id', $employee->id);
    }

    public function canRequestFor(?User $user, int $employeeId): bool
    {
        if ($this->canManageLeave($user)) {
            return true;
        }

        $employee = $this->employeeFor($user);

        return $employee && $employee->id === $employeeId;
    }

    public function canAllocateBalance(?User $user): bool
    {
        return $this->canManageLeave($user);
    }

    public function canSupervisorApprove(?User $user, LeaveRequest $leaveRequest): bool
    {
        if ($this->canManageLeave($user)) {
            return true;
        }

        if (! $this->isSupervisor($user)) {
            return false;
        }

        $employee = $this->employeeFor($user);

        return $employee && (int) $leaveRequest->supervisor_id === $employee->id;
    }

    public function canFinalApprove(?User $user): bool
    {
        return $this->canManageLeave($user);
    }

    public function canReject(?User $user, LeaveRequest $leaveRequest): bool
    {
        if ($this->canFinalApprove($user)) {
            return true;
        }

        return $leaveRequest->status !== 'Approved'
            && $this->canSupervisorApprove($user, $leaveRequest);
    }

    public function canCancel(?User $user, LeaveRequest $leaveRequest): bool
    {
        if (! in_array($leaveRequest->status, ['Draft', 'Submitted', 'Supervisor Approved'], true)) {
            return false;
        }

        $employee = $this->employeeFor($user);

        return $employee && (int) $leaveRequest->employee_id === $employee->id;
    }

    public function visibleEmployees($employees, ?User $user)
    {
        if ($this->canManageLeave($user)) {
            return $employees;
        }

        $employee = $this->employeeFor($user);

        if (! $employee) {
            return $employees->whereIn('id', []);
        }

        if ($this->isSupervisor($user)) {
            return $employees->filter(fn (Employee $item) => $item->id === $employee->id || (int) $item->supervisor_id === $employee->id)->values();
        }

        return $employees->where('id', $employee->id)->values();
    }

    public function role(?User $user): string
    {
        return $user?->role ?? 'HR Admin';
    }

    public function canManageLeave(?User $user): bool
    {
        return ! $user || in_array($user->role, ['Admin', 'NGO Admin', 'HR Admin'], true);
    }

    private function isSupervisor(?User $user): bool
    {
        return $user?->role === 'Supervisor';
    }

    private function employeeFor(?User $user): ?Employee
    {
        if (! $user) {
            return null;
        }

        return Employee::query()
            ->where('organization_id', $user->organization_id)
            ->where('email', $user->email)
            ->first();
    }
}
