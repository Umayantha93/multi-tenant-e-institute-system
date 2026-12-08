<?php

namespace App\Http\Controllers\Api\Platform;

use App\Actions\CreateInstitute;
use App\Enums\PaymentMethod;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Support\SriLankanPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return TenantResource::collection(
            Tenant::query()->with('owner')->withCount('students')->latest()->paginate(20),
        );
    }

    public function store(StoreTenantRequest $request, CreateInstitute $createInstitute): JsonResponse
    {
        return (new TenantResource($createInstitute->handle($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant): TenantResource
    {
        return new TenantResource($tenant->load('owner')->loadCount('students'));
    }

    public function update(Request $request, Tenant $tenant): TenantResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'brand_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['sometimes', Rule::enum(TenantStatus::class)],
        ]);

        if (array_key_exists('phone', $data)) {
            $data['phone'] = SriLankanPhone::normalize($data['phone']);
        }

        $tenant->update($data);

        return new TenantResource($tenant->fresh()->load('owner')->loadCount('students'));
    }

    public function destroy(Tenant $tenant): Response
    {
        $tenant->delete();

        return response()->noContent();
    }

    public function recordOnboarding(Request $request, Tenant $tenant): TenantResource
    {
        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        if ($tenant->onboarding_paid_at) {
            abort(422, 'The setup fee is already recorded.');
        }

        $tenant->update([
            'onboarding_paid_at' => now(),
            'onboarding_method' => $data['method'],
            'onboarding_reference' => $data['reference'] ?? null,
        ]);

        return new TenantResource($tenant->fresh()->load('owner')->loadCount('students'));
    }
}
