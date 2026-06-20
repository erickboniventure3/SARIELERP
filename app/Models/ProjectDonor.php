<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProjectDonor extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'portfolio',
        'commitment',
        'status',
    ];

    protected $casts = [
        'commitment' => 'decimal:2',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }
}
