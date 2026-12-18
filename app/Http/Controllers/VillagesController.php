<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\VillageDetailsRequest;
use App\Services\VillageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Controller for handling Villages io
 */
class VillagesController extends Controller
{
    public function __construct(private VillageService $service) {}

    /**
     * Creates an index pages for villages
     * @param string $world Name of the world
     * @return View A view containing villages' index page
     */
    public function index(string $world): View { return view('villages', ['world' => $world, 'page' => 'Villages']); }

    /**
     * Creates a page for a specific village
     * @param string $world Name of the world
     * @param Request $req Object containing the http request
     * @return View A view containing a page for specific village
     */
    public function show(string $world, Request $req): View
    {
        $name = $this->service->name($world, $req->integer('id'))['name'];
        return view('village', ['world' => $world, 'page' => 'Villages', 'name' => $name]);
    }

    /**
     * Handles request for a subset of world conquers
     * @param string $world Name of the world
     * @param ListRequest $req Validated paging and filter arguments
     * @return array json object conctaining the subset of wolrd conquers
     */
    public function global_conquers(string $world, ListRequest $req): array
    {
        return $this->service->global_conquers($world, $req->filter(), $req->offset(), $req->items());
    }

    /**
     * Handles all api requests for village's details
     * @param string $world Name of the world
     * @param VillageDetailsRequest $req Validated view and its arguments
     * @return array json object containing the apropriate response
     */
    public function details(string $world, VillageDetailsRequest $req): array
    {
        return match ($req->view()) {
            'overview' => $this->service->overview($world, $req->id()),
            'history' => $this->service->history($world, $req->id(), $req->offset(), $req->items()),
            'conquers' => $this->service->conquers($world, $req->id(), $req->filter(), $req->offset(), $req->items()),
            'name' => $this->service->name($world, $req->id()),
        };
    }
}
