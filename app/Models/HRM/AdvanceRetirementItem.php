<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvanceRetirementItem extends Model
{
    protected $fillable = [
        'organization_id',
        'advance_request_id',
        'advance_request_document_id',
        'item_description',
        'project',
        'activity',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function advanceRequest(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequest::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(AdvanceRequestDocument::class, 'advance_request_document_id');
    }
}
