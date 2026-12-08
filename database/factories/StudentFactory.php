<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'admission_number' => fake()->unique()->numerify('STU-####'),
            'full_name' => fake()->name(),
            'phone' => '94771230000',
            'parent_name' => fake()->name(),
            'parent_phone' => '94771234567',
            'grade' => 'O/L',
            'school' => 'Royal College',
            'status' => 'active',
            'portal_token' => Str::random(48),
        ];
    }
}
