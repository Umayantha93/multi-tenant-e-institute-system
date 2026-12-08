<?php

namespace App\Actions;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\FeeMath;
use App\Support\SriLankanPhone;
use Illuminate\Support\Facades\DB;

class CreateInstitute
{
    public function handle(array $data): Tenant
    {
        return DB::transaction(function () use ($data): Tenant {
            $settings = PlatformSetting::current();

            $tenant = Tenant::query()->create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'email' => $data['email'] ?? null,
                'phone' => SriLankanPhone::normalize($data['phone'] ?? null),
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'brand_color' => $data['brand_color'] ?? '#2b88c4',
                'status' => TenantStatus::Active,
                'onboarding_fee' => FeeMath::money($data['onboarding_fee'] ?? $settings->onboarding_fee),
            ]);

            User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'phone' => SriLankanPhone::normalize($data['owner_phone'] ?? null),
                'password' => $data['owner_password'],
                'role' => UserRole::Owner,
                'status' => 'active',
            ]);

            return $tenant->load('owner');
        });
    }
}
