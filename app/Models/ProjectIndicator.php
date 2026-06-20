<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectIndicator extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'name', 'target', 'actual', 'unit', 'status', 'description'];

    protected $casts = [
        'target' => 'decimal:2',
        'actual' => 'decimal:2',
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
