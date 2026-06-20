<?php

namespace App\Http\Controllers\Api\HRM\Concerns;

use Illuminate\Http\Request;

trait ResolvesOrganization
{
    protected function organizationId(Request $request): int
    {
        $user = $request->user();

        if ($user?->role === 'Super Admin') {
            return (int) $request->input('organization_id', $user->organization_id ?: 1);
        }

        return (int) ($user->organization_id ?? $request->input('organization_id', 1));
    }
}
