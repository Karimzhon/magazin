<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Phone::normalize($this->string('phone')->value()),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'digits_between:11,15',
                'unique:customers,phone',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Введите имя клиента.',
            'phone.required' => 'Введите номер телефона.',
            'phone.digits_between' => 'Введите номер телефона полностью.',
            'phone.unique' => 'Клиент с таким номером уже есть.',
        ];
    }
}
