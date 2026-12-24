<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\Feature\DatabaseTestCase;

class CreateUserTest extends DatabaseTestCase
{
    protected $connectionsToTransact = ['tw2-stats', 'world-admin'];

    public function createApplication()
    {
        $app = parent::createApplication();
        // The testing database belongs to the default connection's role
        config(['database.connections.world-admin' => config('database.connections.tw2-stats')]);
        return $app;
    }

    public function test_creates_a_user_who_sets_the_password_at_the_link(): void
    {
        $this->assertSame(0, Artisan::call('user:create', ['email' => 'New@Example.com']));
        $user = User::on('world-admin')->sole();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->password);
        $this->assertStringContainsString('/set-password#email=new%40example.com&expires=', Artisan::output());
    }

    public function test_an_existing_user_gets_a_new_link_only_without_a_password(): void
    {
        Artisan::call('user:create', ['email' => 'new@example.com']);
        $this->artisan('user:create', ['email' => 'new@example.com'])
            ->expectsOutputToContain('already exists')->expectsOutputToContain('/set-password#')->assertSuccessful();

        User::on('world-admin')->sole()->update(['password' => 'battery staple']);
        $this->artisan('user:create', ['email' => 'new@example.com'])
            ->expectsOutputToContain('already exists')->doesntExpectOutputToContain('/set-password#')->assertSuccessful();
        $this->assertSame(1, User::on('world-admin')->count());
    }

    public function test_google_users_get_no_link(): void
    {
        config(['auth.method' => 'google']);
        $this->artisan('user:create', ['email' => 'new@example.com'])->doesntExpectOutputToContain('/set-password#')->assertSuccessful();
    }

    public function test_refuses_an_invalid_email(): void
    {
        $this->artisan('user:create', ['email' => 'nope'])->assertFailed();
        $this->assertSame(0, User::on('world-admin')->count());
    }
}
