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
        return [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            // The uuid of the link
            'token' => ['nullable', 'string'],
        ];
    }

    /**
     * @return string The password
     */
    public function password(): string { return $this->validated('password'); }

    /**
     * @return string The uuid of the link, empty without one
     */
    public function token(): string { return (string) $this->validated('token'); }
}
