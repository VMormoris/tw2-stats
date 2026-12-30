<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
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
     * Creates the link where a user without a password sets one, instead of the user's earlier link
     * @param User $user The user, from create()
     * @return string A link that works for a day, until the password is set. Its uuid follows
     *  a #, so browsers don't send it and no log on the way can have it
     */
    public function passwordLink(User $user): string
    {
        $uuid = (string) Str::uuid();
        $this->users->setPasswordToken($user, $this->hash($uuid), now()->addDay());
        return route('password.setup') . "#$uuid";
    }

    /**
     * Sets the password of a user who has none
     * @param string $uuid The uuid of the link from passwordLink()
     * @param string $password The password
     * @return bool Whether it was set: false when the link is wrong, too old or already used
     */
    public function setPassword(string $uuid, string $password): bool
    {
        return $this->users->setFirstPassword($this->hash($uuid), $password);
    }

    /** What the database has of a link's uuid, so that reading it doesn't give a link that works */
    private function hash(string $uuid): string { return hash('sha256', $uuid); }
}
