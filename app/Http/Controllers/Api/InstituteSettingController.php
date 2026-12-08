<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use App\Models\PlatformSetting;
use App\Support\SriLankanPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstituteSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $settings = PlatformSetting::current();

        return response()->json([
            'institute' => new TenantResource($tenant),
            'commission_percent' => $settings->commission_percent,
            'can_edit' => $request->user()->managesInstitute(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()?->managesInstitute(), 403, 'Only the institute owner or an admin can do that.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'brand_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $data['phone'] = SriLankanPhone::normalize($data['phone'] ?? null);
        $request->user()->tenant->update($data);

        return $this->show($request);
    }
}
