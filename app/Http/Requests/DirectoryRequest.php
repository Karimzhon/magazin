<?php

namespace App\Http\Requests;

use App\Enums\Directory;
use App\Support\SearchText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class DirectoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                $this->uniqueName(),
            ],
        ];
    }

    /**
     * «Чехлы» и «чехлы» — одно и то же. База сравнивает кириллицу
     * с учётом регистра, поэтому проверяем сами.
     */
    private function uniqueName(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            /** @var Directory $directory */
            $directory = $this->route('directory');

            $hasSameName = $directory->query()
                ->whereKeyNot($this->route('id'))
                ->pluck('name')
                ->contains(fn (string $name) => SearchText::normalize($name) === SearchText::normalize($value));

            if ($hasSameName) {
                $fail('Такое название уже есть.');
            }
        };
    }
}
