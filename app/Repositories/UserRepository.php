<?php

namespace App\Repositories;

use App\Models\User;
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
     * Sets the password of a user who has none
     * @param string $email Email in lowercase
     * @param string $password The password, which is stored hashed
     * @return bool Whether it was set: false when nobody without a password has the email
     */
    public function setFirstPassword(string $email, string $password): bool
    {
        return User::where('email', $email)->whereNull('password')->update(['password' => Hash::make($password)]) === 1;
    }
}
