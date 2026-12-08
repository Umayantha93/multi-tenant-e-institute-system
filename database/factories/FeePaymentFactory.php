<?php

namespace Database\Factories;

use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeePayment>
 */
class FeePaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'student_id' => Student::factory(),
            'fee_kind' => FeeKind::ClassFee,
            'amount' => '1000.00',
            'method' => PaymentMethod::Cash,
            'paid_on' => now()->toDateString(),
        ];
    }
}
