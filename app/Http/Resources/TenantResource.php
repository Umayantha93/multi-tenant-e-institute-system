<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'phone' => $this->phone,
            'city' => $this->city,
            'address' => $this->address,
            'brand_color' => $this->brand_color,
            'status' => $this->status?->value,
            'onboarding_fee' => $this->onboarding_fee,
            'onboarding_paid_at' => $this->onboarding_paid_at?->toIso8601String(),
            'onboarding_method' => $this->onboarding_method,
            'onboarding_reference' => $this->onboarding_reference,
            'students_count' => $this->whenCounted('students'),
            'owner' => new UserResource($this->whenLoaded('owner')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
