<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;

class AdvancePolicy extends Model
{
    protected $fillable = [
        'organization_id',
        'categories',
        'maximum_amount',
        'default_retirement_days',
        'require_project',
        'block_when_overdue',
        'require_evidence_for_retirement',
    ];

    protected $casts = [
        'categories' => 'array',
        'maximum_amount' => 'decimal:2',
        'default_retirement_days' => 'integer',
        'require_project' => 'boolean',
        'block_when_overdue' => 'boolean',
        'require_evidence_for_retirement' => 'boolean',
    ];

    public static function forOrganization(int $organizationId): self
    {
        return static::firstOrCreate(
            ['organization_id' => $organizationId],
            [
                'categories' => static::defaultCategories(),
                'maximum_amount' => null,
                'default_retirement_days' => 14,
                'require_project' => false,
                'block_when_overdue' => true,
                'require_evidence_for_retirement' => true,
            ]
        );
    }

    public static function defaultCategories(): array
    {
        return ['Travel', 'Workshop', 'Procurement', 'Per Diem', 'Emergency', 'Other'];
    }
}
