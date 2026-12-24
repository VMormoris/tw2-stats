<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Controller for signing in with a password, and signing out
 */
class LoginController extends Controller
{
    public function __construct(private AuthService $service) {}

    /**
     * Creates the login page
     * @param Request $req Object containing the http request
     * @return View A view that loads the Vue app, with what the login page shows
     */
    public function show(Request $req): View
    {
        return view('admin', ['page' => 'login', 'title' => 'Sign in', 'form' => [
            'method' => config('auth.method'),
            'email' => $req->old('email'),
            'error' => $req->session()->get('errors')?->first(),
        ]]);
    }

    /**
     * Handles the login form
     * @param LoginRequest $req Validated email and password
     * @return RedirectResponse To the page that asked for the login, or back to the form with an error
     */
    public function store(LoginRequest $req): RedirectResponse
    {
        if (!$this->service->attempt($req->credentials())) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }
        $req->session()->regenerate();
        return redirect()->intended(route('admin'));
    }

    /**
     * Signs out the user
     * @param Request $req Object containing the http request
     * @return RedirectResponse To the login page
     */
    public function destroy(Request $req): RedirectResponse
    {
        $this->service->logout();
        $req->session()->invalidate();
        $req->session()->regenerateToken();
        return redirect()->route('login');
    }
}
