<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\MediaSourceController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaSourceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'playable_type' => ['required', Rule::in(['movie', 'episode', 'channel'])],
            'playable_id' => ['required', 'integer'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'format' => ['required', 'in:hls,mp4,webm'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'license' => ['required', 'string', 'max:255'],
            'rights_holder' => ['required', 'string', 'max:255'],
            'license_type' => ['required', Rule::in(array_keys(MediaSourceController::LICENSE_TYPES))],
            'rights_url' => ['required', 'url:http,https', 'max:2048'],
            'territories' => ['required', 'string', 'max:255'],
            'valid_until' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
            'subtitles' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
