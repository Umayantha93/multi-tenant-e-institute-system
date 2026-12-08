<?php

namespace App\Models;

use App\Enums\TenantStatus;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'slug', 'email', 'phone', 'city', 'address', 'brand_color', 'status', 'onboarding_fee', 'onboarding_paid_at', 'onboarding_method', 'onboarding_reference'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'onboarding_fee' => 'decimal:2',
            'onboarding_paid_at' => 'datetime',
        ];
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', 'owner');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class)->withoutGlobalScope('tenant');
    }

    public function classBatches(): HasMany
    {
        return $this->hasMany(ClassBatch::class)->withoutGlobalScope('tenant');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class)->withoutGlobalScope('tenant');
    }
}
