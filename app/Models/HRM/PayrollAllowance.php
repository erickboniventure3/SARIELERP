<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollAllowance extends Model
{
    protected $fillable = ['organization_id', 'payroll_item_id', 'employee_id', 'name', 'type', 'amount', 'is_recurring'];

    protected $casts = ['amount' => 'decimal:2', 'is_recurring' => 'boolean'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
