<?php

namespace App\Http\Requests;

class VillageDetailsRequest extends DetailsRequest
{
    protected function views(): array { return ['overview', 'history', 'conquers', 'name']; }
}
