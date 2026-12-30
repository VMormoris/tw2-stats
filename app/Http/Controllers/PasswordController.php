<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetPasswordRequest;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller for the page where a new user sets their password, at the link of user:create
 */
class PasswordController extends Controller
{
    public function __construct(private UserService $service) {}

    /**
     * Creates the page, which is the same for everyone: the server doesn't see
     * what follows the # of the link until the form is sent
     * @param Request $req Object containing the http request
     * @return View A view that loads the Vue app, with what the page shows
     */
    public function show(Request $req): View
    {
        return view('admin', ['page' => 'set-password', 'title' => 'Set your password', 'form' => ['error' => $req->session()->get('errors')?->first()]]);
    }

    /**
     * Handles the page's form
     * @param SetPasswordRequest $req Validated password, with the uuid of the link
     * @return RedirectResponse To the login page, or back to the form with an error
     */
    public function store(SetPasswordRequest $req): RedirectResponse
    {
        if (!$this->service->setPassword($req->token(), $req->password())) {
            return back()->withErrors(['link' => trans('auth.link')]);
        }
        return redirect()->route('login');
    }
}
