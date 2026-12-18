<?php

namespace App\Http\Requests;

class PlayerDetailsRequest extends DetailsRequest
{
    protected function views(): array { return ['overview', 'history', 'conquers', 'villages', 'changes', 'stats', 'name']; }
}
