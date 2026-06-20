<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationModuleIsActive
{
    public function handle(Request $request, Closure $next, string $moduleCode): Response
    {
        $user = $request->user();

        if (! $user || $user->role === 'Super Admin') {
            return $next($request);
        }

        $organization = Organization::query()
            ->with(['modules' => fn ($query) => $query->where('code', $moduleCode)])
            ->find($user->organization_id);

        $module = $organization?->modules->first();

        if (! $module || ! in_array($module->pivot->status, ['Active', 'Trial'], true)) {
            abort(403, 'This module is not active for your organization.');
        }

        if ($module->pivot->expires_at && Carbon::parse($module->pivot->expires_at)->isPast()) {
            abort(403, 'This module subscription has expired.');
        }

        return $next($request);
    }
}
