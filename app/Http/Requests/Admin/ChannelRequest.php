<?php

namespace App\Http\Requests\Admin;

use App\Models\Channel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChannelRequest extends FormRequest
{
    public function rules(): array
    {
        $channel = $this->route('channel');
        $id = $channel instanceof Channel ? $channel->getKey() : $channel;
        return [
            'channel_category_id' => ['required', 'exists:channel_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('channels', 'slug')->ignore($id)],
            'logo_url' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string'],
            'country' => ['required', 'string', 'size:2'],
            'language' => ['required', 'string', 'max:10'],
            'active' => ['nullable', 'boolean'],
            'status' => ['required', 'in:unknown,online,offline'],
        ];
    }
}
