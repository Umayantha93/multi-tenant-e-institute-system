<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\ClassBatch;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'student_id' => Student::factory(),
            'class_batch_id' => ClassBatch::factory(),
            'qr_token' => Str::lower(Str::random(32)),
            'status' => 'active',
            'discount_type' => DiscountType::None,
            'discount_value' => '0.00',
            'enrolled_on' => now()->toDateString(),
        ];
    }
}
