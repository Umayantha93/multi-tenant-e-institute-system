<?php

namespace Database\Factories;

use App\Models\FeePayment;
use App\Models\FeeShare;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeShare>
 */
class FeeShareFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'payment_id' => FeePayment::factory(),
            'base_amount' => '1000.00',
            'teacher_percent' => '60.00',
            'teacher_amount' => '600.00',
            'institute_percent' => '40.00',
            'institute_amount' => '400.00',
            'platform_percent' => '8.00',
            'platform_amount' => '80.00',
            'institute_net' => '320.00',
        ];
    }
}
