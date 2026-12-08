<?php

namespace App\Http\Resources;

use App\Support\FeeMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'qr_token' => $this->qr_token,
            'discount_type' => $this->discount_type?->value,
            'discount_value' => $this->discount_value,
            'enrolled_on' => $this->enrolled_on?->toDateString(),
            'expected_fee' => $this->relationLoaded('classBatch') && $this->classBatch
                ? $this->expectedFee()
                : null,
            'student' => new StudentResource($this->whenLoaded('student')),
            'class' => $this->whenLoaded('classBatch', fn () => [
                'id' => $this->classBatch->id,
                'name' => $this->classBatch->name,
                'subject' => $this->classBatch->subject,
                'grade' => $this->classBatch->grade,
                'fee_amount' => $this->classBatch->fee_amount,
                'fee_cadence' => $this->classBatch->fee_cadence?->value,
                'schedule_days' => $this->classBatch->schedule_days ?? [],
                'start_time' => $this->classBatch->start_time,
                'end_time' => $this->classBatch->end_time,
                'location' => $this->classBatch->location,
            ]),
            'paid_this_month' => $this->when(isset($this->paid_this_month), fn () => FeeMath::money($this->paid_this_month)),
        ];
    }
}
