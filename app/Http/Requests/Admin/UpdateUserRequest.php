<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UpdateUserRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $id = is_object($user) ? $user->getKey() : $user;
        return [
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
            'role_id' => ['nullable', 'exists:roles,id'],
            'blocked' => ['nullable', 'boolean'],
            'redirect_to_index' => ['nullable', 'boolean'],
        ];
    }
}
