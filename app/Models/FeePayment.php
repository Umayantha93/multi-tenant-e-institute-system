<?php

namespace App\Models;

use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\FeePaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['tenant_id', 'student_id', 'enrollment_id', 'class_batch_id', 'recorded_by', 'fee_kind', 'amount', 'method', 'reference', 'notes', 'paid_on'])]
class FeePayment extends Model
{
    /** @use HasFactory<FeePaymentFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee_kind' => FeeKind::class,
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function classBatch(): BelongsTo
    {
        return $this->belongsTo(ClassBatch::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class, 'payment_id');
    }

    public function share(): HasOne
    {
        return $this->hasOne(FeeShare::class, 'payment_id');
    }
}
