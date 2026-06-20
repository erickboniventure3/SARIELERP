<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PayrollStatutoryItem extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'calculation_type',
        'amount',
        'rate',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'rate' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }
}
