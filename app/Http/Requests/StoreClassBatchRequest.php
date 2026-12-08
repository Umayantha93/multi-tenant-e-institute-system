<?php

namespace App\Http\Requests;

use App\Enums\FeeCadence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->managesInstitute() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:120'],
            'grade' => ['required', 'string', 'max:40'],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id)->where('role', 'teacher');
                }),
            ],
            'fee_amount' => ['required', 'numeric', 'min:0'],
            'fee_cadence' => ['required', Rule::enum(FeeCadence::class)],
            'schedule_days' => ['required', 'array', 'min:1'],
            'schedule_days.*' => ['string', Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:120'],
        ];
    }
}
