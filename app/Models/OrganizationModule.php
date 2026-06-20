<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationModule extends Model
{
    protected $fillable = [
        'organization_id',
        'platform_module_id',
        'status',
        'activated_at',
        'expires_at',
        'source_plan',
    ];

    protected $casts = [
        'activated_at' => 'date',
        'expires_at' => 'date',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(PlatformModule::class, 'platform_module_id');
    }
}
