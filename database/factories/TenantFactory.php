<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company().' Tuition';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '94112345678',
            'city' => 'Colombo',
            'address' => fake()->streetAddress(),
            'brand_color' => '#2b88c4',
            'status' => TenantStatus::Active,
            'onboarding_fee' => '25000.00',
        ];
    }
}
