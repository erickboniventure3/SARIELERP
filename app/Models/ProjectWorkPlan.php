<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectWorkPlan extends Model
{
    protected $fillable = [
        'organization_id',
        'project_id',
        'period',
        'milestone',
        'owner',
        'status',
        'progress',
    ];

    protected $casts = [
        'progress' => 'integer',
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
