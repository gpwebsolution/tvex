<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFavoriteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:movie,series,channel'],
            'id' => ['required', 'integer'],
        ];
    }
}
