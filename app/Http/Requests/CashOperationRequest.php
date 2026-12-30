<?php

namespace App\Http\Requests;

use App\Enums\CashOperationType;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashOperationRequest extends FormRequest
{
    public function rules(): array
    {
        $allowedMethods = [
            PaymentMethod::Cash,
            PaymentMethod::Transfer,
        ];

        return [
            'operation_key' => ['required', 'uuid'],
            'type' => ['required', Rule::enum(CashOperationType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only($allowedMethods)],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'reason' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }
}
