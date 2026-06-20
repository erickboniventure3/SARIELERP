<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'start_date',
        'end_date',
        'status',
        'signed_contract_path',
        'renewal_reminder_at',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'renewal_reminder_at' => 'date'];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
