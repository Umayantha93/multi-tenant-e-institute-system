<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\TeacherPayout;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherPayout>
 */
class TeacherPayoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'teacher_id' => User::factory(),
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'collected_amount' => '10000.00',
            'payout_amount' => '6000.00',
            'status' => PayoutStatus::Pending,
        ];
    }
}
