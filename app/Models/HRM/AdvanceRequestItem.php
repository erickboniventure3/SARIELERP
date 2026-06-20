<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvanceRequestItem extends Model
{
    protected $fillable = [
        'organization_id',
        'advance_request_id',
        'project',
        'activity',
        'item_requested',
        'number_of_days',
        'location',
        'start_date',
        'end_date',
        'rate_amount',
        'quantity',
        'line_total',
        'notes',
    ];

    protected $casts = [
        'number_of_days' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'rate_amount' => 'decimal:2',
        'quantity' => 'integer',
        'line_total' => 'decimal:2',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function advanceRequest(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequest::class);
    }
}
