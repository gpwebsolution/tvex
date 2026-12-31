<?php

namespace App\Http\Requests\Admin;

use App\Models\Series;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeriesRequest extends FormRequest
{
    public function rules(): array
    {
        $series = $this->route('series');
        $id = $series instanceof Series ? $series->getKey() : $series;
        return [
            'title' => ['required', 'string', 'max:255'],
            'original_title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('series', 'slug')->ignore($id)],
            'overview' => ['nullable', 'string'],
            'released_on' => ['nullable', 'date'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'age_rating' => ['nullable', 'string', 'max:10'],
            'kind' => ['required', 'in:standard,cartoon,documentary'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'poster_url' => ['nullable', 'url:http,https', 'max:255'],
            'backdrop_url' => ['nullable', 'url:http,https', 'max:255'],
            'trailer_url' => ['nullable', 'url:http,https', 'max:255'],
            'genres' => ['nullable', 'string', 'max:500'],
            'director' => ['nullable', 'string', 'max:255'],
            'cast' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
