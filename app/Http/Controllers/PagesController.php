<?php

namespace App\Http\Controllers;

use App\Services\PageHeadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Controller for the site's pages, which Vue renders
 */
class PagesController extends Controller
{
    public function __construct(private PageHeadService $service) {}

    /**
     * Creates the document that every page starts from
     * @param Request $req Object containing the http request
     * @param string $path Path of the page
     * @return View A view that loads the Vue app, which decides whether the page exists
     */
    public function __invoke(Request $req, string $path = ''): View
    {
        return view('app', $this->service->of($path, $req->integer('id')));
    }
}
