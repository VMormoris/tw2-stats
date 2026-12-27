<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Validates the arguments of an entity's details endpoint
 */
abstract class DetailsRequest extends ListRequest
{
    /**
     * @return string[] Views the endpoint can respond with
     */
    abstract protected function views(): array;

    /**
     * @return string[] Kinds of conquers the endpoint can show
     */
    protected function shows(): array { return ['all', 'gains', 'losses']; }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return parent::rules() + [
            // Id 0 is valid: player 0 is Barbarians and tribe 0 is Not in tribe
            'id' => ['required', 'integer', 'min:0'],
            'view' => ['nullable', Rule::in($this->views())],
            'show' => ['nullable', Rule::in($this->shows())],
            'spec' => ['nullable', 'required_if:view,stats', Rule::in(['gvt', 'lvt', 'gvp', 'lvp', 'barbarians'])],
        ];
    }

    /**
     * @return int Id of the requested entity
     */
    public function id(): int { return (int) $this->validated('id'); }

    /**
     * @return string Requested view
     */
    public function view(): string { return $this->validated('view') ?? 'overview'; }

    /**
     * @return string Which conquers to show
     */
    public function show(): string { return $this->validated('show') ?? 'all'; }

    /**
     * @return string Specification of the requested stats
     */
    public function spec(): string { return $this->validated('spec'); }
}
