<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.mimetypes' => 'Подойдёт фото в формате JPG, PNG или WebP.',
            'photo.max' => 'Фото слишком большое. Максимум 5 МБ.',
            'photo.uploaded' => 'Фото не загрузилось. Попробуйте другое.',
        ];
    }
}
