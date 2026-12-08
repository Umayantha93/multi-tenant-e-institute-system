<?php

namespace App\Http\Requests;

use App\Enums\ClassFormat;
use App\Enums\FeeCadence;
use App\Models\PlatformSetting;
use App\Support\ClassShare;
use App\Support\FeeMath;
use Illuminate\Contracts\Validation\Validator;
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
            'format' => ['required', Rule::enum(ClassFormat::class)],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query): void {
                    $query->where('tenant_id', $this->user()?->tenant_id)->where('role', 'teacher');
                }),
            ],
            'fee_amount' => ['required', 'numeric', 'min:0'],
            'fee_cadence' => ['required', Rule::enum(FeeCadence::class)],
            'teacher_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'institute_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'schedule_days' => ['required', 'array', 'min:1'],
            'schedule_days.*' => ['string', Rule::in(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $teacherPercent = FeeMath::money($this->input('teacher_percent'));
            $institutePercent = FeeMath::money($this->input('institute_percent'));

            if (! ClassShare::balances($teacherPercent, $institutePercent)) {
                $validator->errors()->add('teacher_percent', 'Teacher and institute percentages must add up to 100.');
            }

            $platformPercent = (string) PlatformSetting::current()->commission_percent;

            if (FeeMath::cents($institutePercent) < FeeMath::cents($platformPercent)) {
                $validator->errors()->add(
                    'institute_percent',
                    "The institute share has to cover the platform commission of {$platformPercent}%.",
                );
            }
        });
    }
}
