<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeePaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fee_kind' => $this->fee_kind?->value,
            'amount' => $this->amount,
            'method' => $this->method?->value,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'paid_on' => $this->paid_on?->toDateString(),
            'student' => new StudentResource($this->whenLoaded('student')),
            'class' => new ClassBatchResource($this->whenLoaded('classBatch')),
            'commission' => new CommissionResource($this->whenLoaded('commission')),
            'share' => new FeeShareResource($this->whenLoaded('share')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
