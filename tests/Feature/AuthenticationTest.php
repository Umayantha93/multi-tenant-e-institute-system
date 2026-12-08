<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_sign_in_and_receive_a_token(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::Cashier,
            'email' => 'cashier@brightmind.test',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'cashier@brightmind.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.role', 'cashier')
            ->assertJsonPath('user.tenant.slug', $tenant->slug);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_unknown_credentials_are_rejected(): void
    {
        $this->postJson('/api/login', [
            'email' => 'missing@einstitute.test',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_a_suspended_institute_cannot_sign_in(): void
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Suspended]);
        User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => 'owner@horizon.test',
        ]);

        $this->postJson('/api/login', [
            'email' => 'owner@horizon.test',
            'password' => 'password',
        ])->assertForbidden();
    }
}
