<?php

namespace App\Repositories;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;

/**
 * Queries on the users table
 */
class UserRepository
{
    /**
     * @param string $email Email in lowercase
     * @return User|null The user with the email, if there is one
     */
    public function findByEmail(string $email): ?User { return User::where('email', $email)->first(); }

    /**
     * Adds a user without a password, unless there is one with the email. It
     * needs the world-admin connection, since the default one can't add rows
     * @param string $email Email in lowercase
     * @return User The new user, or the one that has the email
     */
    public function firstOrCreate(string $email): User { return User::on('world-admin')->firstOrCreate(['email' => $email]); }

    /**
     * Stores the token that lets a user set a password
     * @param User $user The user, from firstOrCreate(): it needs the world-admin connection too
     * @param string $token Hash of the token
     * @param CarbonInterface $expires When the token stops working
     */
    public function setPasswordToken(User $user, string $token, CarbonInterface $expires): void
    {
        $user->forceFill(['password_token' => $token, 'password_token_expires_at' => $expires])->save();
    }

    /**
     * Sets the password of the user who has a token, but no password
     * @param string $token Hash of the token
     * @param string $password The password, which is stored hashed
     * @return bool Whether it was set: false when no such user has the token, or it's too old
     */
    public function setFirstPassword(string $token, string $password): bool
    {
        return User::where('password_token', $token)->where('password_token_expires_at', '>', now())
            ->whereNull('password')->update(['password' => Hash::make($password)]) === 1;
    }
}
