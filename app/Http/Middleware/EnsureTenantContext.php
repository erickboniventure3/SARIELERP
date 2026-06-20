<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role === 'Super Admin') {
            return $next($request);
        }

        $requestedOrganizationId = $request->integer('organization_id');

        if ($requestedOrganizationId > 0 && $requestedOrganizationId !== (int) $user->organization_id) {
            abort(403, 'You cannot access another organization.');
        }

        $organization = Organization::query()->find($user->organization_id);

        if (! $organization) {
            abort(403, 'Your organization is not configured.');
        }

        if (in_array($organization->subscription_status, ['Suspended', 'Cancelled'], true)
            || $organization->billing_status === 'Blocked') {
            abort(403, 'Your organization subscription is not active.');
        }

        return $next($request);
    }
}
