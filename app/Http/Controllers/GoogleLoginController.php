<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

/**
 * Controller for signing in with Google
 */
class GoogleLoginController extends Controller
{
    public function __construct(private AuthService $service) {}

    /**
     * Sends the visitor to Google
     * @return SymfonyRedirectResponse To Google's page, which returns to the callback
     */
    public function redirect(): SymfonyRedirectResponse { return Socialite::driver('google')->redirect(); }

    /**
     * Handles the visitor's return from Google
     * @param Request $req Object containing the http request
     * @return RedirectResponse To the page that asked for the login, or back to the login page with an error
     */
    public function callback(Request $req): RedirectResponse
    {
        // Google sends no code when the visitor cancels
        if (!$req->filled('code')) {
            return $this->failed('auth.google');
        }
        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->failed('auth.google');
        } catch (GuzzleException $e) {
            report($e);
            return $this->failed('auth.google');
        }

        if (!$this->service->google($google)) {
            return $this->failed('auth.google_unknown');
        }
        $req->session()->regenerate();
        return redirect()->intended(route('admin'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => trans($message)]);
    }
}
