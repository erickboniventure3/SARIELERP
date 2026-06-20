<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;

class CompanyHoliday extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'holiday_date',
        'is_recurring',
        'description',
    ];

    protected $casts = [
        'holiday_date' => 'date',
        'is_recurring' => 'boolean',
    ];
}
