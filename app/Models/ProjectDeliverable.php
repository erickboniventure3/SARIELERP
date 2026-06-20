<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDeliverable extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'title', 'owner', 'due_date', 'status', 'description'];

    protected $casts = ['due_date' => 'date'];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
