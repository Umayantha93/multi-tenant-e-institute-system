<?php

namespace App\Http\Requests;

use App\Enums\FeeKind;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->handlesDesk() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where('tenant_id', $this->user()?->tenant_id),
            ],
            'enrollment_id' => [
                'nullable',
                'integer',
                Rule::exists('enrollments', 'id')->where('tenant_id', $this->user()?->tenant_id),
            ],
            'fee_kind' => ['required', Rule::enum(FeeKind::class)],
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120', Rule::requiredIf($this->input('method') === PaymentMethod::BankSlip->value)],
            'notes' => ['nullable', 'string', 'max:500'],
            'paid_on' => ['nullable', 'date'],
        ];
    }
}
