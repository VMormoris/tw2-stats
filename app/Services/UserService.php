<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;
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
     * @return string A link that works for a day, until the password is set. Its parameters
     *  follow a #, so browsers don't send them and no log on the way can have them
     */
    public function passwordLink(User $user): string
    {
        // Signed without the host, so it works at every address of the site
        $link = URL::temporarySignedRoute('password.setup', now()->addDay(), ['email' => $user->email], false);
        return url(Str::replaceFirst('?', '#', $link));
    }

    /**
     * Sets the password of a user who has none
     * @param array<string, string|null> $link Parameters of the link from passwordLink()
     * @param string $password The password
     * @return bool Whether it was set: false when the link is wrong, too old or already used
     */
    public function setPassword(array $link, string $password): bool
    {
        if (!URL::hasValidSignature(Request::create(route('password.setup', $link, false)), false)) {
            return false;
        }
        return $this->users->setFirstPassword($link['email'], $password);
    }
}
