<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'leave_type_id',
        'supervisor_id',
        'start_date',
        'end_date',
        'days_requested',
        'reason',
        'status',
        'supervisor_reviewed_by',
        'supervisor_reviewed_at',
        'supervisor_comment',
        'approved_at',
        'final_approved_by',
        'final_approval_comment',
        'rejection_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'supervisor_reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }
}
