<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeShareResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'teacher_percent' => $this->teacher_percent,
            'teacher_amount' => $this->teacher_amount,
            'institute_percent' => $this->institute_percent,
            'institute_amount' => $this->institute_amount,
            'platform_percent' => $this->platform_percent,
            'platform_amount' => $this->platform_amount,
            'institute_net' => $this->institute_net,
        ];
    }
}
