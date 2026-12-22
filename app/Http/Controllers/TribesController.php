<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\TribeDetailsRequest;
use App\Services\TribeService;

/**
 * Controller for handling Tribes io
 */
class TribesController extends Controller
{
    public function __construct(private TribeService $service) {}

    /**
     * Handles request for subset of tribes' leaderboard
     * @param string $world Name of the world
     * @param ListRequest $req Validated paging and filter arguments
     * @return array json object containing the requested subset of the leaderboard
     */
    public function leaderboard(string $world, ListRequest $req): array
    {
        return $this->service->leaderboard($world, $req->filter(), $req->page(), $req->items());
    }

    /**
     * Handles all api requests for tribe's details
     * @param string $world Name of the world
     * @param TribeDetailsRequest $req Validated view and its arguments
     * @return array json object containing the apropriate response
     */
    public function details(string $world, TribeDetailsRequest $req): array
    {
        return match ($req->view()) {
            'overview' => $this->service->overview($world, $req->id()),
            'history' => $this->service->history($world, $req->id(), $req->page(), $req->items()),
            'conquers' => $this->service->conquers($world, $req->id(), $req->show(), $req->filter(), $req->page(), $req->items()),
            'members' => $this->service->members($world, $req->id(), $req->filter(), $req->page(), $req->items()),
            'changes' => $this->service->changes($world, $req->id(), $req->page(), $req->items()),
            'stats' => $this->service->stats($world, $req->id(), $req->spec()),
            'name' => ['name' => $this->service->name($world, $req->id())],
        };
    }
}
