<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admission_number' => $this->admission_number,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'parent_name' => $this->parent_name,
            'parent_phone' => $this->parent_phone,
            'grade' => $this->grade,
            'school' => $this->school,
            'address' => $this->address,
            'status' => $this->status,
            'notes' => $this->notes,
            'portal_url' => rtrim((string) config('einstitute.frontend_url'), '/').'/portal/'.$this->portal_token,
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
