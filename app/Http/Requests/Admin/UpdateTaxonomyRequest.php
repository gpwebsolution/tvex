<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaxonomyRequest extends FormRequest
{
    public function rules(): array
    {
        $table = match ((string) $this->route('type')) {
            'categories' => 'categories',
            'genres' => 'genres',
            'channel_categories' => 'channel_categories',
            default => null,
        };
        if ($table === null) {
            return [];
        }
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique($table, 'slug')->ignore($this->route('id'))],
        ];
    }
}
