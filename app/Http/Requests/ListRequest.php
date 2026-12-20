<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validates the paging and filtering arguments shared by every list endpoint
 */
class ListRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'integer', 'min:1', 'max:100'],
            // Filters are matched against the nname columns, the longest is VARCHAR(49)
            'filter' => ['nullable', 'string', 'max:49'],
        ];
    }

    /**
     * @return int Number of records per page
     */
    public function items(): int { return (int) ($this->validated('items') ?? 12); }

    /**
     * @return int Number of the requested page
     */
    public function page(): int { return (int) ($this->validated('page') ?? 1); }

    /**
     * @return string Text to look for in names, lowercased like the nname columns
     */
    public function filter(): string { return Str::lower((string) $this->validated('filter')); }
}
