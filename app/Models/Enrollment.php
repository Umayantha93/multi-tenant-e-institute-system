<?php

namespace App\Models;

use App\Enums\DiscountType;
use App\Models\Concerns\BelongsToTenant;
use App\Support\FeeMath;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'student_id', 'class_batch_id', 'qr_token', 'status', 'discount_type', 'discount_value', 'enrolled_on'])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'enrolled_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classBatch(): BelongsTo
    {
        return $this->belongsTo(ClassBatch::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function expectedFee(): string
    {
        return FeeMath::expected(
            (string) $this->classBatch->fee_amount,
            $this->discount_type,
            (string) $this->discount_value,
        );
    }
}
