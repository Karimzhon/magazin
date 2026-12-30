<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'login' => mb_strtolower($this->string('login')->value()),
        ]);
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        // Суперадмину здесь меняют только логин и пароль, чтобы он не лишил себя доступа.
        $isRoleFixed = $user?->isSuperAdmin() ?? false;

        // Второго суперадмина создать нельзя.
        $allowedRoles = [
            UserRole::Admin,
            UserRole::Seller,
        ];

        return [
            'login' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[\p{L}\d._-]+$/u',
                Rule::unique('users', 'login')->ignore($user),
            ],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:8',
                'max:72',
            ],
            'role' => [
                Rule::excludeIf($isRoleFixed),
                'required',
                Rule::enum(UserRole::class)->only($allowedRoles),
            ],
            'is_active' => [
                Rule::excludeIf($isRoleFixed),
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'login.regex' => 'В логине могут быть только буквы, цифры, точка, дефис и подчёркивание.',
            'login.unique' => 'Такой логин уже занят.',
        ];
    }
}
