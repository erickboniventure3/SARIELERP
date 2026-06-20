<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryStructure extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'basic_salary',
        'salary_grade',
        'payment_frequency',
        'bank_name',
        'bank_account_number',
        'tax_identification_number',
        'social_security_number',
        'is_active',
    ];

    protected $casts = ['basic_salary' => 'decimal:2', 'is_active' => 'boolean'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
