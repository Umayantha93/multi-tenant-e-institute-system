<?php

namespace App\Actions;

use App\Enums\FeeKind;
use App\Models\Commission;
use App\Models\Enrollment;
use App\Models\FeePayment;
use App\Models\FeeShare;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\ClassShare;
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
                $enrollment = Enrollment::query()->with(['student', 'classBatch'])->findOrFail($data['enrollment_id']);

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
                $class = $enrollment?->classBatch;
                $allocation = ClassShare::allocate(
                    (string) $payment->amount,
                    (string) ($class->teacher_percent ?? '0'),
                    (string) ($class->institute_percent ?? '100'),
                    (string) $settings->commission_percent,
                );

                Commission::query()->create([
                    'tenant_id' => $payment->tenant_id,
                    'payment_id' => $payment->id,
                    'base_amount' => $payment->amount,
                    'percent' => $allocation['platform_percent'],
                    'commission_amount' => $allocation['platform_amount'],
                ]);

                FeeShare::query()->create([
                    'tenant_id' => $payment->tenant_id,
                    'payment_id' => $payment->id,
                    'class_batch_id' => $class?->id,
                    'teacher_id' => $class?->teacher_id,
                    ...$allocation,
                    'base_amount' => $payment->amount,
                ]);
            }

            return $payment->load(['student', 'classBatch', 'commission', 'share']);
        });
    }
}
