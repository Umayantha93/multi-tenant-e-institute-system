<?php

namespace Database\Factories;

use App\Models\Commission;
use App\Models\FeePayment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commission>
 */
class CommissionFactory extends Factory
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
            'percent' => '8.00',
            'commission_amount' => '80.00',
        ];
    }
}
