<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorldDetailsRequest;
use App\Services\WorldService;

/**
 * Controller for handling Worlds io
 */
class WorldsController extends Controller
{
    public function __construct(private WorldService $service) {}

    /**
     * Handles the api requests for the list of worlds
     * @return array json object containing every world
     */
    public function directory(): array { return ['worlds' => $this->service->directory()]; }

    /**
     * Handles all api requests for world's details
     * @param string $world Name of the world
     * @param WorldDetailsRequest $req Validated view
     * @return array json object containing the apropriate response
     */
    public function details(string $world, WorldDetailsRequest $req): array
    {
        return match ($req->view()) {
            'overview' => $this->service->overview($world),
            'tribes' => $this->service->tribes($world),
            'players' => $this->service->players($world),
            'villages' => $this->service->villages($world),
        };
    }
}
