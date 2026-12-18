<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorldDetailsRequest;
use App\Services\WorldService;
use Illuminate\Contracts\View\View;

/**
 * Controller for handling Worlds io
 */
class WorldsController extends Controller
{
    public function __construct(private WorldService $service) {}

    /**
     * Creates the page of a world
     * @param string $world Name of the world
     * @return View A view containing the world's page
     */
    public function index(string $world): View
    {
        return view('world', ['world' => $world, 'page' => $world, 'name' => $this->service->name($world)]);
    }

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
