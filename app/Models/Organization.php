<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'contact_email',
        'phone',
        'address',
        'website',
        'primary_color',
        'secondary_color',
        'document_footer_text',
        'logo_path',
        'document_header_logo_path',
        'footer_logo_path',
        'stamp_signature_path',
        'plan',
        'subscription_status',
        'billing_status',
        'subscription_ends_at',
        'settings',
    ];

    protected $casts = [
        'subscription_ends_at' => 'date',
        'settings' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function ngoAdmins(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('role', 'NGO Admin')
            ->orderBy('name');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(PlatformModule::class, 'organization_modules')
            ->withPivot(['status', 'activated_at', 'expires_at', 'source_plan'])
            ->withTimestamps();
    }
}
