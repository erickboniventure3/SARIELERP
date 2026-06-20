<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\PlatformModule;
use App\Support\ModuleCatalog;
use Illuminate\Database\Seeder;

class ModuleSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (ModuleCatalog::current() as $code => $module) {
            PlatformModule::updateOrCreate(
                ['code' => $code],
                $module + ['is_active' => true]
            );
        }

        $modules = PlatformModule::query()->get();

        Organization::query()->get()->each(function (Organization $organization) use ($modules): void {
            foreach ($modules as $module) {
                $organization->modules()->syncWithoutDetaching([
                    $module->id => [
                        'status' => 'Active',
                        'activated_at' => now()->toDateString(),
                        'expires_at' => $organization->subscription_ends_at?->toDateString(),
                        'source_plan' => $organization->plan,
                    ],
                ]);
            }
        });
    }
}
