<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Support\FeeMath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = PlatformSetting::current();

        return response()->json([
            'onboarding_fee' => $settings->onboarding_fee,
            'commission_percent' => $settings->commission_percent,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'onboarding_fee' => ['required', 'numeric', 'min:0'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $settings = PlatformSetting::current();
        $settings->update([
            'onboarding_fee' => FeeMath::money($data['onboarding_fee']),
            'commission_percent' => FeeMath::money($data['commission_percent']),
        ]);

        return response()->json([
            'onboarding_fee' => $settings->onboarding_fee,
            'commission_percent' => $settings->commission_percent,
        ]);
    }
}
