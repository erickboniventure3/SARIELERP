<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    protected $fillable = ['organization_id', 'name', 'period_start', 'period_end', 'status'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date'];

    public function runs(): HasMany
    {
        return $this->hasMany(PayrollRun::class);
    }
}
