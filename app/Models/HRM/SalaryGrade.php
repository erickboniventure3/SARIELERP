<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;

class SalaryGrade extends Model
{
    protected $fillable = [
        'organization_id',
        'code',
        'name',
        'minimum_salary',
        'maximum_salary',
        'currency',
        'description',
    ];

    protected $casts = [
        'minimum_salary' => 'decimal:2',
        'maximum_salary' => 'decimal:2',
    ];
}
