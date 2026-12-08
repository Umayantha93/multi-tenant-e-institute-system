<?php

namespace Database\Factories;

use App\Enums\AttendanceMethod;
use App\Models\Attendance;
use App\Models\ClassBatch;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'enrollment_id' => Enrollment::factory(),
            'class_batch_id' => ClassBatch::factory(),
            'student_id' => Student::factory(),
            'attended_on' => now()->toDateString(),
            'marked_at' => now(),
            'method' => AttendanceMethod::Qr,
        ];
    }
}
