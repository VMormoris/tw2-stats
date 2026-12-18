<?php

namespace App\Http\Requests;

class TribeDetailsRequest extends DetailsRequest
{
    protected function views(): array { return ['overview', 'history', 'conquers', 'members', 'changes', 'stats', 'name']; }

    protected function shows(): array { return ['all', 'gains', 'losses', 'internals']; }
}
