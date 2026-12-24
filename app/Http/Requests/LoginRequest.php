<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validates the email and password of the login form
 */
class LoginRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array{email: string, password: string} The email, lowercased like in the users table, and the password
     */
    public function credentials(): array
    {
        return ['email' => Str::lower($this->validated('email')), 'password' => $this->validated('password')];
    }
}
