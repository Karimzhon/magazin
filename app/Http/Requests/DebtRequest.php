<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DebtRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'operation_key' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'comment' => ['nullable', 'string', 'max:255'],
        ];
    }
}
