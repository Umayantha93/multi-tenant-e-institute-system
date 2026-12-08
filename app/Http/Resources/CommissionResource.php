<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'base_amount' => $this->base_amount,
            'percent' => $this->percent,
            'commission_amount' => $this->commission_amount,
            'created_at' => $this->created_at?->toIso8601String(),
            'tenant' => new TenantResource($this->whenLoaded('tenant')),
            'payment' => new FeePaymentResource($this->whenLoaded('payment')),
        ];
    }
}
