<?php

namespace App\Support;

use App\Models\Organization;
use Illuminate\Support\Carbon;
use JeroenNoten\LaravelAdminLte\Menu\Filters\FilterInterface;

class AdminLteModuleFilter implements FilterInterface
{
    public function transform($item)
    {
        if (empty($item['module'])) {
            return $item;
        }

        $user = auth()->user();

        if (! $user || $user->role === 'Super Admin') {
            return $item;
        }

        $organization = Organization::query()
            ->with(['modules' => fn ($query) => $query->where('code', $item['module'])])
            ->find($user->organization_id);

        $module = $organization?->modules->first();
        $active = $module
            && in_array($module->pivot->status, ['Active', 'Trial'], true)
            && (! $module->pivot->expires_at || ! Carbon::parse($module->pivot->expires_at)->isPast());

        if (! $active) {
            $item['restricted'] = true;
        }

        return $item;
    }
}
