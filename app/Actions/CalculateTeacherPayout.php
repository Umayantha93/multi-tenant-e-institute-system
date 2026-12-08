<?php

namespace App\Actions;

use App\Enums\FeeKind;
use App\Enums\PayoutBasis;
use App\Models\FeePayment;
use App\Models\User;
use App\Support\FeeMath;

class CalculateTeacherPayout
{
    /**
     * @return array{collected_amount: string, payout_amount: string, basis: string|null, rate: string|null}
     */
    public function handle(User $teacher, string $periodStart, string $periodEnd): array
    {
        $collected = FeePayment::query()
            ->where('fee_kind', FeeKind::ClassFee)
            ->whereDate('paid_on', '>=', $periodStart)
            ->whereDate('paid_on', '<=', $periodEnd)
            ->whereHas('classBatch', function ($query) use ($teacher): void {
                $query->where('teacher_id', $teacher->id);
            })
            ->sum('amount');

        $collectedAmount = FeeMath::money($collected);

        $payout = match ($teacher->payout_basis) {
            PayoutBasis::Percentage => FeeMath::percentOf($collectedAmount, (string) ($teacher->payout_rate ?? '0')),
            PayoutBasis::Fixed => FeeMath::money((string) ($teacher->payout_rate ?? '0')),
            default => '0.00',
        };

        return [
            'collected_amount' => $collectedAmount,
            'payout_amount' => $payout,
            'basis' => $teacher->payout_basis?->value,
            'rate' => $teacher->payout_rate !== null ? (string) $teacher->payout_rate : null,
        ];
    }
}
