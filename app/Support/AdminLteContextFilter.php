<?php

namespace App\Support;

use JeroenNoten\LaravelAdminLte\Menu\Filters\FilterInterface;

class AdminLteContextFilter implements FilterInterface
{
    public function transform($item)
    {
        if (empty($item['context_item'])) {
            return $item;
        }

        $user = auth()->user();

        if (! $user) {
            $item['restricted'] = true;
            return $item;
        }

        if ($user->role === 'Super Admin') {
            return array_merge($item, [
                'text' => 'Platform Console',
                'route' => 'admin.platform.overview',
                'icon' => 'fas fa-globe',
                'class' => 'font-weight-bold text-primary',
            ]);
        }

        return array_merge($item, [
            'text' => $user->organization?->name ?? 'Organization Workspace',
            'route' => 'dashboard',
            'icon' => 'fas fa-building',
            'class' => 'font-weight-bold text-success',
        ]);
    }
}
