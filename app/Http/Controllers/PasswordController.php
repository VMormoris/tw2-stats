<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetPasswordRequest;
use App\Models\User;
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
     * Creates the page
     * @param Request $req Object containing the http request
     * @param User $user The new user
     * @return View A view that loads the Vue app, with what the page shows
     */
    public function show(Request $req, User $user): View
    {
        abort_if($user->password !== null, 404);
        return view('admin', ['page' => 'set-password', 'title' => 'Set your password', 'form' => [
            'email' => $user->email,
            'error' => $req->session()->get('errors')?->first(),
        ]]);
    }

    /**
     * Handles the page's form
     * @param SetPasswordRequest $req Validated password
     * @param User $user The new user
     * @return RedirectResponse To the login page
     */
    public function store(SetPasswordRequest $req, User $user): RedirectResponse
    {
        $this->service->setPassword($user, $req->password());
        return redirect()->route('login');
    }
}
