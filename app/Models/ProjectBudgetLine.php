<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectBudgetLine extends Model
{
    protected $fillable = [
        'organization_id',
        'project_id',
        'line',
        'budget',
        'committed',
        'spent',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'committed' => 'decimal:2',
        'spent' => 'decimal:2',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
