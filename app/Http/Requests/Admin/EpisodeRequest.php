<?php

namespace App\Http\Requests\Admin;

use App\Models\Episode;
use App\Models\Season;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EpisodeRequest extends FormRequest
{
    public function rules(): array
    {
        $episode = $this->route('episode');
        $season = $this->route('season');
        $seasonId = $episode instanceof Episode ? $episode->season_id : ($season instanceof Season ? $season->id : null);
        $ignore = $episode instanceof Episode ? $episode->getKey() : null;
        return [
            'number' => [
                'required', 'integer', 'min:0', 'max:65535',
                Rule::unique('episodes', 'number')->where(fn ($query) => $query->where('season_id', $seasonId))->ignore($ignore),
            ],
            'title' => ['required', 'string', 'max:255'],
            'overview' => ['nullable', 'string'],
            'runtime' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'image_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }
}
