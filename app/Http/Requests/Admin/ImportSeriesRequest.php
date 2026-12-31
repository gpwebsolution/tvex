<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportSeriesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tvmaze_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
