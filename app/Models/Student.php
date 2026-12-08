<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'admission_number', 'full_name', 'phone', 'parent_name', 'parent_phone', 'grade', 'school', 'address', 'status', 'portal_token', 'notes'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToTenant, HasFactory;

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->isTeacher()) {
            return $query;
        }

        return $query->whereHas('enrollments', function (Builder $enrollment) use ($user): void {
            $enrollment->where('status', 'active')->whereHas('classBatch', function (Builder $classBatch) use ($user): void {
                $classBatch->where('teacher_id', $user->id);
            });
        });
    }
}
