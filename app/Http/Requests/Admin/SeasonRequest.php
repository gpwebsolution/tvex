<?php

namespace App\Http\Requests\Admin;

use App\Models\Season;
use App\Models\Series;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeasonRequest extends FormRequest
{
    public function rules(): array
    {
        $season = $this->route('season');
        $series = $this->route('series');
        $seriesId = $season instanceof Season ? $season->series_id : ($series instanceof Series ? $series->id : null);
        $ignore = $season instanceof Season ? $season->getKey() : null;
        return [
            'number' => [
                'required', 'integer', 'min:1', 'max:65535',
                Rule::unique('seasons', 'number')->where(fn ($query) => $query->where('series_id', $seriesId))->ignore($ignore),
            ],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }
}
