<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_institute_cannot_see_another_institutes_students(): void
    {
        $brightmind = Tenant::factory()->create(['slug' => 'brightmind']);
        $horizon = Tenant::factory()->create(['slug' => 'horizon']);

        $owner = User::factory()->create([
            'tenant_id' => $brightmind->id,
            'role' => UserRole::Owner,
        ]);

        Student::factory()->create([
            'tenant_id' => $brightmind->id,
            'full_name' => 'Senura Abeysekara',
        ]);
        $hidden = Student::factory()->create([
            'tenant_id' => $horizon->id,
            'full_name' => 'Ishan Wickramasinghe',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/students')
            ->assertOk()
            ->assertJsonFragment(['full_name' => 'Senura Abeysekara'])
            ->assertJsonMissing(['full_name' => 'Ishan Wickramasinghe']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/students/'.$hidden->id)
            ->assertNotFound();
    }

    public function test_only_the_platform_owner_can_open_an_institute(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Owner,
        ]);
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'email' => 'platform@einstitute.test',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/platform/overview')
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/platform/tenants', [
                'name' => 'Lakeview Tuition',
                'slug' => 'lakeview',
                'city' => 'Galle',
                'onboarding_fee' => 15000,
                'owner_name' => 'Ayesha Karunaratne',
                'owner_email' => 'owner@lakeview.test',
                'owner_password' => 'password',
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'lakeview');

        $this->assertDatabaseHas('users', [
            'email' => 'owner@lakeview.test',
            'role' => UserRole::Owner->value,
        ]);
    }
}
