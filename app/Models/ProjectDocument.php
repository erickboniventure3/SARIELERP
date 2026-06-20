<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDocument extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'title', 'type', 'owner', 'file_path', 'original_filename', 'mime_type', 'description'];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
