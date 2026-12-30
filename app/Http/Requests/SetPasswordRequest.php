<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validates the password that a new user sets
 */
class SetPasswordRequest extends FormRequest
{
    /** All that bcrypt reads of a password. SetPassword.vue warns about it too */
    private const MAX_BYTES = 72;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'password' => ['bail', 'required', 'string', 'confirmed', Password::defaults(), function (string $attribute, string $value, Closure $fail) {
                // The max rule counts characters, and some take more than a byte
                if (strlen($value) > self::MAX_BYTES) {
                    $fail(trans('auth.password_too_long'));
                }
            }],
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
