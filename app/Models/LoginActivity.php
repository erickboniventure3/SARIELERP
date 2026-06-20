<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginActivity extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'email',
        'ip_address',
        'user_agent',
        'status',
        'is_suspicious',
        'logged_in_at',
    ];

    protected $casts = [
        'is_suspicious' => 'boolean',
        'logged_in_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
