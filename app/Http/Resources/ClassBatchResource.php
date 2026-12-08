<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassBatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'subject' => $this->subject,
            'grade' => $this->grade,
            'format' => $this->format?->value,
            'fee_amount' => $this->fee_amount,
            'fee_cadence' => $this->fee_cadence?->value,
            'teacher_percent' => $this->teacher_percent,
            'institute_percent' => $this->institute_percent,
            'schedule_days' => $this->schedule_days ?? [],
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'location' => $this->location,
            'status' => $this->status,
            'teacher' => new UserResource($this->whenLoaded('teacher')),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'enrollments_count' => $this->whenCounted('enrollments'),
        ];
    }
}
