<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\FeeShareFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'payment_id', 'class_batch_id', 'teacher_id', 'base_amount', 'teacher_percent', 'teacher_amount', 'institute_percent', 'institute_amount', 'platform_percent', 'platform_amount', 'institute_net'])]
class FeeShare extends Model
{
    /** @use HasFactory<FeeShareFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'teacher_percent' => 'decimal:2',
            'teacher_amount' => 'decimal:2',
            'institute_percent' => 'decimal:2',
            'institute_amount' => 'decimal:2',
            'platform_percent' => 'decimal:2',
            'platform_amount' => 'decimal:2',
            'institute_net' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'payment_id');
    }

    public function classBatch(): BelongsTo
    {
        return $this->belongsTo(ClassBatch::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @param  Builder<FeeShare>  $query
     * @return Builder<FeeShare>
     */
    public function scopePaidBetween(Builder $query, string $start, string $end): Builder
    {
        return $query->whereHas('payment', function (Builder $payment) use ($start, $end): void {
            $payment->whereDate('paid_on', '>=', $start)->whereDate('paid_on', '<=', $end);
        });
    }
}
