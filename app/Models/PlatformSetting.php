<?php

namespace App\Models;

use Database\Factories\PlatformSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['onboarding_fee', 'commission_percent'])]
class PlatformSetting extends Model
{
    /** @use HasFactory<PlatformSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'onboarding_fee' => 'decimal:2',
            'commission_percent' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        $existing = self::query()->first();

        if ($existing) {
            return $existing;
        }

        return self::query()->create([
            'onboarding_fee' => '25000.00',
            'commission_percent' => '8.00',
        ]);
    }
}
