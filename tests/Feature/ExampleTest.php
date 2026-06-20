<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));

        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::create([
            'name' => 'Test NGO',
            'slug' => 'test-ngo',
            'plan' => 'Basic',
            'subscription_status' => 'Active',
            'billing_status' => 'Current',
        ]);

        $user = User::factory()->create([
            'organization_id' => $organization->id,
            'role' => 'HR Admin',
        ]);

        $this->actingAs($user)->get('/dashboard')->assertStatus(200);
    }
}
