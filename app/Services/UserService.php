<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Class for handling the users who can sign in
 */
class UserService
{
    public function __construct(private UserRepository $users) {}

    /**
     * Adds a user, unless there is one with the email
     * @param string $email Email of the user
     * @return User The user with the email
     */
    public function create(string $email): User { return $this->users->firstOrCreate(Str::lower($email)); }

    /**
     * Creates the link where a user without a password sets one
     * @param User $user The user
     * @return string A link that works for a day, until the password is set
     */
    public function passwordLink(User $user): string
    {
        // Signed without the host, so it works at every address of the site
        return url(URL::temporarySignedRoute('password.setup', now()->addDay(), ['user' => $user], false));
    }

    /**
     * Sets the password of a user who has none
     * @param User $user The user
     * @param string $password The password
     */
    public function setPassword(User $user, string $password): void
    {
        if (!$this->users->setFirstPassword($user, $password)) {
            abort(404);
        }
    }
}
