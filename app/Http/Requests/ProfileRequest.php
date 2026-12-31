<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_kids' => ['nullable', 'boolean'],
            'pin' => ['nullable', 'string', 'regex:/^\d{4,6}$/'],
            'remove_pin' => ['nullable', 'boolean'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pin.regex' => 'O PIN deve ter de 4 a 6 dígitos numéricos.',
        ];
    }
}
