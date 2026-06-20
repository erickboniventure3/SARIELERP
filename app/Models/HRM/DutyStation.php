<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DutyStation extends Model
{
    protected $fillable = ['organization_id', 'name', 'location'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
