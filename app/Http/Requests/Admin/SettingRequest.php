<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'new_key' => ['nullable', 'string', 'max:100', 'alpha_dash'],
            'new_value' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
