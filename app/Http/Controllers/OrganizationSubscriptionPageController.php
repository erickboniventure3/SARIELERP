<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OrganizationSubscriptionPageController extends Controller
{
    use ResolvesOrganization;

    public function __invoke(Request $request): View
    {
        $organization = Organization::query()
            ->with('modules')
            ->findOrFail($this->organizationId($request));

        $modules = $organization->modules
            ->sortBy('name')
            ->map(function ($module) {
                $expiresAt = $module->pivot->expires_at
                    ? Carbon::parse($module->pivot->expires_at)
                    : null;

                return [
                    'module' => $module,
                    'status' => $module->pivot->status,
                    'activated_at' => $module->pivot->activated_at
                        ? Carbon::parse($module->pivot->activated_at)
                        : null,
                    'expires_at' => $expiresAt,
                    'source_plan' => $module->pivot->source_plan,
                    'is_available' => in_array($module->pivot->status, ['Active', 'Trial'], true)
                        && (! $expiresAt || $expiresAt->isFuture()),
                ];
            })
            ->values();

        return view('organization.subscription', [
            'organization' => $organization,
            'modules' => $modules,
            'activeModules' => $modules->where('is_available', true)->count(),
        ]);
    }
}
