<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChannelFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:100', 'alpha_dash'],
        ];
    }
}
