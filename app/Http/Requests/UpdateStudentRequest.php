<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Support\SriLankanPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStudentRequest extends FormRequest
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
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'admission_number' => [
                'required',
                'string',
                'max:40',
                Rule::unique('students', 'admission_number')
                    ->where('tenant_id', $this->user()?->tenant_id)
                    ->ignore($student->id),
            ],
            'full_name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'parent_name' => ['required', 'string', 'max:160'],
            'parent_phone' => ['required', 'string', 'max:20'],
            'grade' => ['required', 'string', 'max:40'],
            'school' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (SriLankanPhone::normalize($this->input('parent_phone')) === null) {
                $validator->errors()->add('parent_phone', 'Enter a Sri Lankan phone number, for example 077 123 4567.');
            }

            if ($this->filled('phone') && SriLankanPhone::normalize($this->input('phone')) === null) {
                $validator->errors()->add('phone', 'Enter a Sri Lankan phone number, for example 077 123 4567.');
            }
        });
    }
}
