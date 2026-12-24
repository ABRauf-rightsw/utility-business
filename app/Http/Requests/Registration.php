<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class Registration extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120', 'email' => 'required|email|max:200|unique:users',
            'password' => ['required', 'string', 'confirmed', 'min:12', function ($key, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Password exceeds 72 bytes.');
                }
            }],
            'business' => 'required|string|max:120', 'industry' => ['required', Rule::in(config('business.industries'))],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{7,22}$/'], 'city' => 'required|string|max:100'];
    }
}
