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
            // From the link, whose signature covers them
            'email' => ['nullable', 'string'],
            'expires' => ['nullable', 'string'],
            'signature' => ['nullable', 'string'],
        ];
    }

    /**
     * @return string The password
     */
    public function password(): string { return $this->validated('password'); }

    /**
     * @return array<string, string|null> The parameters of the link
     */
    public function link(): array { return $this->safe(['email', 'expires', 'signature']); }
}
