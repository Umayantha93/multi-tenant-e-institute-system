<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherPayoutResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'collected_amount' => $this->collected_amount,
            'payout_amount' => $this->payout_amount,
            'status' => $this->status?->value,
            'paid_on' => $this->paid_on?->toDateString(),
            'notes' => $this->notes,
            'teacher' => new UserResource($this->whenLoaded('teacher')),
        ];
    }
}
