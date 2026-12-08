<?php

namespace App\Models;

use App\Enums\ClassFormat;
use App\Enums\FeeCadence;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ClassBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'teacher_id', 'name', 'subject', 'grade', 'format', 'fee_amount', 'fee_cadence', 'teacher_percent', 'institute_percent', 'schedule_days', 'start_time', 'end_time', 'location', 'status'])]
class ClassBatch extends Model
{
    /** @use HasFactory<ClassBatchFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'format' => ClassFormat::class,
            'fee_amount' => 'decimal:2',
            'fee_cadence' => FeeCadence::class,
            'teacher_percent' => 'decimal:2',
            'institute_percent' => 'decimal:2',
            'schedule_days' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    /**
     * @param  Builder<ClassBatch>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): Builder
    {
        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        return $query;
    }
}
