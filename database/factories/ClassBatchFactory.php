<?php

namespace Database\Factories;

use App\Enums\FeeCadence;
use App\Models\ClassBatch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassBatch>
 */
class ClassBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'O/L Combined Maths',
            'subject' => 'Combined Maths',
            'grade' => 'O/L',
            'fee_amount' => '3500.00',
            'fee_cadence' => FeeCadence::Monthly,
            'schedule_days' => ['mon', 'wed', 'fri'],
            'start_time' => '16:00',
            'end_time' => '18:00',
            'location' => 'Hall A',
            'status' => 'active',
        ];
    }
}
