<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'test@example.com'], [
            'organization_id' => 1,
            'name' => 'Test User',
            'role' => 'HR Admin',
            'password' => 'password',
        ]);

        $this->call([
            RolePermissionSeeder::class,
            DemoDataSeeder::class,
            ProjectModuleSeeder::class,
            ModuleSubscriptionSeeder::class,
            PlatformDemoSeeder::class,
        ]);
    }
}
