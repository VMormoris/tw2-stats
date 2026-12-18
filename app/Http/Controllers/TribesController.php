<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\TribeDetailsRequest;
use App\Services\TribeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Controller for handling Tribes io
 */
class TribesController extends Controller
{
    public function __construct(private TribeService $service) {}

    /**
     * Creates an index pages for tribes
     * @param string $world Name of the world
     * @return View A view containing tribes' index page
     */
    public function index(string $world): View { return view('tribes', ['world' => $world, 'page' => 'Tribes']); }

    /**
     * Creates a page for a specific tribe
     * @param string $world Name of the world
     * @param Request $req Object containing the http request
     * @return View A view containing a page for specific tribe
     */
    public function show(string $world, Request $req): View
    {
        $name = $this->service->name($world, $req->integer('id'))['name'];
        return view('tribe', ['world' => $world, 'page' => 'Tribes', 'name' => $name]);
    }

    /**
     * Handles request for subset of tribes' leaderboard
     * @param string $world Name of the world
     * @param ListRequest $req Validated paging and filter arguments
     * @return array json object containing the requested subset of the leaderboard
     */
    public function leaderboard(string $world, ListRequest $req): array
    {
        return $this->service->leaderboard($world, $req->filter(), $req->offset(), $req->items());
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
            'history' => $this->service->history($world, $req->id(), $req->offset(), $req->items()),
            'conquers' => $this->service->conquers($world, $req->id(), $req->show(), $req->filter(), $req->offset(), $req->items()),
            'members' => $this->service->members($world, $req->id(), $req->filter(), $req->offset(), $req->items()),
            'changes' => $this->service->changes($world, $req->id(), $req->offset(), $req->items()),
            'stats' => $this->service->stats($world, $req->id(), $req->spec()),
            'name' => $this->service->name($world, $req->id()),
        };
    }
}
