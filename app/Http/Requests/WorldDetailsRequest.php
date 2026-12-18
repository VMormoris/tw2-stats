<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the arguments of the world's details endpoint
 */
class WorldDetailsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'view' => ['nullable', Rule::in(['overview', 'tribes', 'players', 'villages'])],
        ];
    }

    /**
     * @return string Requested view
     */
    public function view(): string { return $this->validated('view') ?? 'overview'; }
}
