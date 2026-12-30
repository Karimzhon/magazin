<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DebtPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        $allowedMethods = [
            PaymentMethod::Cash,
            PaymentMethod::Transfer,
        ];

        return [
            'operation_key' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only($allowedMethods)],
        ];
    }
}
