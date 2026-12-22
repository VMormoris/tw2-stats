<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\PlayerDetailsRequest;
use App\Services\PlayerService;

/**
 * Controller for handling Players io
 */
class PlayersController extends Controller
{
    public function __construct(private PlayerService $service) {}

    /**
     * Handles request for subsets of players' leaderboards
     * @param string $world Name of the world
     * @param ListRequest $req Validated paging and filter arguments
     * @return array json object containing the requested subset of the leaderboard
     */
    public function leaderboard(string $world, ListRequest $req): array
    {
        return $this->service->leaderboard($world, $req->filter(), $req->page(), $req->items());
    }

    /**
     * Handles all api requests for player's details
     * @param string $world Name of the world
     * @param PlayerDetailsRequest $req Validated view and its arguments
     * @return array json object containing the apropriate response
     */
    public function details(string $world, PlayerDetailsRequest $req): array
    {
        return match ($req->view()) {
            'overview' => $this->service->overview($world, $req->id()),
            'history' => $this->service->history($world, $req->id(), $req->page(), $req->items()),
            'conquers' => $this->service->conquers($world, $req->id(), $req->show(), $req->filter(), $req->page(), $req->items()),
            'villages' => $this->service->villages($world, $req->id(), $req->filter(), $req->page(), $req->items()),
            'changes' => $this->service->changes($world, $req->id(), $req->page(), $req->items()),
            'stats' => $this->service->stats($world, $req->id(), $req->spec()),
            'name' => ['name' => $this->service->name($world, $req->id())],
        };
    }
}
