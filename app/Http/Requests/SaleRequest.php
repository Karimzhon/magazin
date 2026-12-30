<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'customer_id' => [
                'nullable',
                Rule::requiredIf($this->input('payment_method') === PaymentMethod::Debt->value),
                'integer',
                'exists:customers,id',
            ],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'discount' => ['required', 'integer', 'min:0'],
            'cash_amount' => ['required', 'integer', 'min:0'],
            'transfer_amount' => ['required', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.price' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Добавьте хотя бы один товар.',
            'customer_id.required' => 'Для продажи в долг выберите клиента.',
        ];
    }
}
