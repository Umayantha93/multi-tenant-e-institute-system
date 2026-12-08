<?php

namespace App\Actions;

use App\Enums\FeeKind;
use App\Models\Commission;
use App\Models\Enrollment;
use App\Models\FeePayment;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\FeeMath;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordFeePayment
{
    public function __construct(private TenantContext $tenants) {}

    /**
     * @param  array{student_id: int, enrollment_id?: int|null, fee_kind: string, amount: string|float|int, method: string, reference?: string|null, notes?: string|null, paid_on?: string|null}  $data
     */
    public function handle(array $data, User $recorder): FeePayment
    {
        return DB::transaction(function () use ($data, $recorder): FeePayment {
            $enrollment = null;

            if (! empty($data['enrollment_id'])) {
                $enrollment = Enrollment::query()->with('student')->findOrFail($data['enrollment_id']);

                if ($enrollment->student_id !== (int) $data['student_id']) {
                    throw ValidationException::withMessages([
                        'enrollment_id' => 'That class card does not belong to this student.',
                    ]);
                }
            }

            $payment = FeePayment::query()->create([
                'tenant_id' => $this->tenants->tenantId,
                'student_id' => $data['student_id'],
                'enrollment_id' => $enrollment?->id,
                'class_batch_id' => $enrollment?->class_batch_id,
                'recorded_by' => $recorder->id,
                'fee_kind' => $data['fee_kind'],
                'amount' => FeeMath::money($data['amount']),
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_on' => $data['paid_on'] ?? now()->toDateString(),
            ]);

            if ($payment->fee_kind === FeeKind::ClassFee) {
                $settings = PlatformSetting::current();

                Commission::query()->create([
                    'tenant_id' => $payment->tenant_id,
                    'payment_id' => $payment->id,
                    'base_amount' => $payment->amount,
                    'percent' => $settings->commission_percent,
                    'commission_amount' => FeeMath::percentOf((string) $payment->amount, (string) $settings->commission_percent),
                ]);
            }

            return $payment->load(['student', 'classBatch', 'commission']);
        });
    }
}
