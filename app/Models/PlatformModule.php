<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformModule extends Model
{
    protected $fillable = ['name', 'code', 'description', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function organizationModules(): HasMany
    {
        return $this->hasMany(OrganizationModule::class);
    }
}
