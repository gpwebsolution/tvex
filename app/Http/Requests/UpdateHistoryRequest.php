<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHistoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:movie,episode,channel'],
            'id' => ['required', 'integer'],
            'position' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
