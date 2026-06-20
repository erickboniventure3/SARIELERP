<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmploymentDetail extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'employment_type',
        'start_date',
        'end_date',
        'probation_end_date',
        'contract_type',
        'salary_grade',
        'project_assigned',
        'donor_assigned',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'probation_end_date' => 'date'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
