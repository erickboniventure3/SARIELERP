<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'code', 'monthly_price', 'max_users', 'storage_gb', 'features', 'is_active'];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'features' => 'array',
        'is_active' => 'boolean',
    ];
}
