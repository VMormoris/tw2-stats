<?php

namespace App\Services;

use App\Repositories\UserRepository;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as GoogleUser;

/**
 * Class for signing users in and out
 */
class AuthService
{
    public function __construct(private Factory $auth, private UserRepository $users) {}

    /**
     * Signs in the user with an email and password
     * @param array{email: string, password: string} $credentials What the visitor typed
     * @return bool Whether they are right
     */
    public function attempt(array $credentials): bool { return $this->auth->guard()->attempt($credentials); }

    /**
     * Signs in the user that has the email of a Google account
     * @param GoogleUser $google The Google account
     * @return bool Whether Google verified the email and a user has it
     */
    public function google(GoogleUser $google): bool
    {
        if (($google->getRaw()['email_verified'] ?? false) !== true) {
            return false;
        }
        $user = $this->users->findByEmail(Str::lower($google->getEmail()));
        if ($user === null) {
            return false;
        }
        $this->auth->guard()->login($user);
        return true;
    }

    /**
     * Signs out the current user
     */
    public function logout(): void { $this->auth->guard()->logout(); }
}
