<?php

namespace App\Console\Commands;

use App\Console\Concerns\ConnectsAsAdmin;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Adds a user who can sign in to the admin pages. With passwords, it prints the
 * link where the user sets theirs; for a user who hasn't, it prints a new one.
 */
class CreateUser extends Command
{
    use ConnectsAsAdmin;

    protected $signature = 'user:create {email : Email the user signs in with, that of the Google account with AUTH_METHOD=google}';

    protected $description = 'Add a user who can sign in to the admin pages';

    public function handle(UserService $users): int
    {
        $email = $this->argument('email');
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return self::FAILURE;
        }

        $this->connectAsAdmin();
        $user = $users->create($email);
        $this->info($user->wasRecentlyCreated ? "Created user {$user->email}" : "User {$user->email} already exists");

        if (config('auth.method') === 'password' && $user->password === null) {
            $this->line('The password can be set within a day at:');
            $this->line($users->passwordLink($user));
        }
        return self::SUCCESS;
    }
}
