<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'sort' => ['nullable', 'in:recent,rating,title,oldest'],
        ];
    }
}
