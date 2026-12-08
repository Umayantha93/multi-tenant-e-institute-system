<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attended_on' => $this->attended_on?->toDateString(),
            'marked_at' => $this->marked_at?->toIso8601String(),
            'method' => $this->method?->value,
            'student' => new StudentResource($this->whenLoaded('student')),
            'class' => new ClassBatchResource($this->whenLoaded('classBatch')),
        ];
    }
}
