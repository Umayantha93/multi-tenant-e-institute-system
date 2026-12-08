<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use App\Models\Commission;
use App\Models\PlatformSetting;
use App\Models\Student;
use App\Models\Tenant;
use App\Support\FeeMath;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class OverviewController extends Controller
{
    public function __invoke(TenantContext $context): JsonResponse
    {
        $stats = $context->unscoped(function (): array {
            $monthStart = now()->startOfMonth()->toDateString();

            return [
                'institutes' => Tenant::query()->count(),
                'active_institutes' => Tenant::query()->where('status', 'active')->count(),
                'students' => Student::query()->where('status', 'active')->count(),
                'commission_this_month' => FeeMath::money(
                    Commission::query()->whereDate('created_at', '>=', $monthStart)->sum('commission_amount'),
                ),
                'commission_total' => FeeMath::money(Commission::query()->sum('commission_amount')),
                'onboarding_collected' => FeeMath::money(
                    Tenant::query()->whereNotNull('onboarding_paid_at')->sum('onboarding_fee'),
                ),
                'onboarding_outstanding' => FeeMath::money(
                    Tenant::query()->whereNull('onboarding_paid_at')->sum('onboarding_fee'),
                ),
            ];
        });

        $settings = PlatformSetting::current();

        return response()->json([
            'stats' => $stats,
            'settings' => [
                'onboarding_fee' => $settings->onboarding_fee,
                'commission_percent' => $settings->commission_percent,
            ],
            'recent_institutes' => TenantResource::collection(
                Tenant::query()->with('owner')->withCount('students')->latest()->limit(6)->get(),
            ),
        ]);
    }
}
