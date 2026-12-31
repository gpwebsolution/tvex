<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SelectProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pin' => ['nullable', 'string', 'max:10'],
        ];
    }
}
