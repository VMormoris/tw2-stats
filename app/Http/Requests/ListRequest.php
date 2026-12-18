<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
     * @return int Number of records to skip
     */
    public function offset(): int { return ((int) ($this->validated('page') ?? 1) - 1) * $this->items(); }

    /**
     * @return string LIKE pattern matching names that contain the filter
     */
    public function filter(): string { return '%' . $this->validated('filter') . '%'; }
}
