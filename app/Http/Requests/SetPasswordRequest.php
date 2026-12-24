<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validates the password that a new user sets
 */
class SetPasswordRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'confirmed', Password::defaults()]];
    }

    /**
     * @return string The password
     */
    public function password(): string { return $this->validated('password'); }
}
