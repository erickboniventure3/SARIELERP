<?php

namespace App\Models\HRM;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrAuditLog extends Model
{
    protected $fillable = ['organization_id', 'user_id', 'action', 'auditable_type', 'auditable_id', 'metadata'];

    protected $casts = ['metadata' => 'array'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
