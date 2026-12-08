<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TeacherPayoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'teacher_id', 'period_start', 'period_end', 'collected_amount', 'payout_amount', 'status', 'paid_on', 'notes'])]
class TeacherPayout extends Model
{
    /** @use HasFactory<TeacherPayoutFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'collected_amount' => 'decimal:2',
            'payout_amount' => 'decimal:2',
            'status' => PayoutStatus::class,
            'paid_on' => 'date',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
