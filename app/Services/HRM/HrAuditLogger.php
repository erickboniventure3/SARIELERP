<?php

namespace App\Services\HRM;

use App\Models\HRM\HrAuditLog;
use Illuminate\Database\Eloquent\Model;

class HrAuditLogger
{
    public function log(int $organizationId, string $action, Model $auditable, array $metadata = []): void
    {
        HrAuditLog::create([
            'organization_id' => $organizationId,
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'metadata' => $metadata,
        ]);
    }
}
