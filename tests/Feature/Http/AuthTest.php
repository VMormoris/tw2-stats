<?php

namespace Tests\Feature\Http;

use App\Models\User;
use App\Services\UserService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\DatabaseTestCase;

class AuthTest extends DatabaseTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['email' => 'admin@example.com', 'password' => 'correct horse']);
    }

    public function test_only_users_open_the_admin_page(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->post('/logout')->assertRedirect('/login');
        $this->actingAs($this->user)->get('/admin')->assertOk()->assertSee('<title>Admin - tw2 stats</title>', false);
        $this->get('/login')->assertRedirect('/admin');
    }

    public function test_signs_in_with_a_password_and_out(): void
    {
        $this->get('/admin');
        $this->login('Admin@Example.com', 'correct horse')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_credentials_return_to_the_form_with_an_error(): void
    {
        User::factory()->create(['email' => 'new@example.com', 'password' => null]);
        foreach (['admin@example.com', 'nobody@example.com', 'new@example.com'] as $email) {
            $this->from('/login')->login($email, 'wrong')->assertRedirect('/login');
            $this->assertGuest();
            $this->assertSame(['method' => 'password', 'email' => $email, 'error' => trans('auth.failed')], $this->get('/login')->viewData('form'));
        }
    }

    public function test_limits_the_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login('admin@example.com', 'wrong')->assertRedirect();
        }
        $this->login('ADMIN@example.com', 'correct horse')->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_sign_in_never_leaves_the_site(): void
    {
        $this->head('/admin', ['Referer' => 'https://evil.example.com/'])->assertRedirect('/login');
        $this->login('admin@example.com', 'correct horse')->assertRedirect('/admin');
    }

    public function test_an_email_that_is_not_text_is_refused(): void
    {
        $this->post('/login', ['email' => ['admin@example.com'], 'password' => 'correct horse'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_new_user_sets_a_password_once(): void
    {
        [$user, $uuid] = $this->invite('new@example.com');
        $this->assertNotSame($uuid, $user->password_token);

        $this->get('/set-password')->assertOk()->assertViewHas('form', ['error' => null]);
        $this->setPassword($uuid, 'battery staple', 'other')->assertRedirect('/set-password')->assertSessionHasErrors('password')->assertSessionMissing('_old_input.token');
        $this->setPassword($uuid, 'short')->assertSessionHasErrors('password');
        $this->assertNull($user->fresh()->password);

        $this->setPassword($uuid, 'battery staple')->assertRedirect('/login');
        $this->assertTrue(Hash::check('battery staple', $user->fresh()->password));

        $this->assertRefused($uuid, 'another one');
        $this->assertTrue(Hash::check('battery staple', $user->fresh()->password));
    }

    public function test_refuses_a_password_longer_than_bcrypt_reads(): void
    {
        [$user, $uuid] = $this->invite('new@example.com');
        // Bcrypt reads 72 bytes, and an é takes two
        foreach ([str_repeat('a', 73), str_repeat('é', 37)] as $password) {
            $this->setPassword($uuid, $password)->assertRedirect('/set-password')->assertSessionHasErrors(['password' => trans('auth.password_too_long')]);
        }
        $this->assertNull($user->fresh()->password);

        $this->setPassword($uuid, str_repeat('é', 36))->assertRedirect('/login');
        $this->assertTrue(Hash::check(str_repeat('é', 36), $user->fresh()->password));
    }

    public function test_a_password_that_is_not_text_is_refused(): void
    {
        $this->post('/set-password', ['token' => 'x', 'password' => ['battery staple'], 'password_confirmation' => ['battery staple']])->assertSessionHasErrors('password');
    }

    public function test_refuses_password_links_that_are_wrong_replaced_or_old(): void
    {
        [$user, $first] = $this->invite('new@example.com');
        [, $second] = $this->invite('new@example.com');
        User::factory()->create(['password' => null]);
        foreach ([null, '', (string) Str::uuid(), $user->fresh()->password_token, $first] as $uuid) {
            $this->assertRefused($uuid);
        }
        $this->travel(25)->hours();
        $this->assertRefused($second);
        $this->assertSame(0, User::whereNotNull('password')->whereKeyNot($this->user->id)->count());
    }

    public function test_limits_the_attempts_to_set_a_password(): void
    {
        [$user, $uuid] = $this->invite('new@example.com');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertRefused((string) Str::uuid());
        }
        // The login form is limited by email too, which this one must ignore
        $this->post('/set-password', ['email' => 'other@example.com', 'token' => $uuid, 'password' => 'battery staple', 'password_confirmation' => 'battery staple'])->assertTooManyRequests();
        $this->assertNull($user->fresh()->password);
    }

    public function test_signs_in_with_google(): void
    {
        config(['auth.method' => 'google']);
        $this->google(['email' => 'Admin@example.com', 'email_verified' => true]);
        $this->get('/auth/google/callback?code=1')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->user);
    }

    #[DataProvider('strangers')]
    public function test_other_google_accounts_cannot_sign_in(array $account): void
    {
        config(['auth.method' => 'google']);
        $this->google($account);
        $this->get('/auth/google/callback?code=1')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame(['method' => 'google', 'email' => null, 'error' => trans('auth.google_unknown')], $this->get('/login')->viewData('form'));
    }

    public static function strangers(): array
    {
        return [
            'unknown email' => [['email' => 'nobody@example.com', 'email_verified' => true]],
            'unverified email' => [['email' => 'admin@example.com', 'email_verified' => false]],
            'email that may be unverified' => [['email' => 'admin@example.com']],
        ];
    }

    public function test_cancelling_at_google_returns_to_the_login_page(): void
    {
        config(['auth.method' => 'google']);
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/login')->assertSessionHasErrors(['email' => trans('auth.google')]);
        $this->assertGuest();
    }

    #[DataProvider('failures')]
    public function test_failures_at_google_return_to_the_login_page(\Exception $e): void
    {
        config(['auth.method' => 'google']);
        Socialite::shouldReceive('driver->user')->andThrow($e);
        $this->get('/auth/google/callback?code=1')->assertRedirect('/login')->assertSessionHasErrors(['email' => trans('auth.google')]);
        $this->assertGuest();
    }

    public static function failures(): array
    {
        return [
            'invalid state' => [new InvalidStateException()],
            'no connection' => [new ConnectException('No connection', new Request('GET', '/'))],
        ];
    }

    public function test_sends_the_visitor_to_google(): void
    {
        config(['auth.method' => 'google', 'services.google.client_id' => 'client', 'services.google.client_secret' => 'secret', 'app.url' => 'https://stats.example.com']);
        $location = $this->get('/auth/google/redirect')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString('redirect_uri=' . urlencode('https://stats.example.com/auth/google/callback'), $location);
    }

    public function test_only_the_configured_method_exists(): void
    {
        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/google/callback?code=1')->assertNotFound();

        [, $uuid] = $this->invite('new@example.com');
        config(['auth.method' => 'google']);
        $this->login('admin@example.com', 'correct horse')->assertNotFound();
        $this->get('/set-password')->assertNotFound();
        $this->setPassword($uuid, 'battery staple')->assertNotFound();
        $this->assertGuest();
    }

    private function login(string $email, string $password) { return $this->post('/login', ['email' => $email, 'password' => $password]); }

    /** A user without a password, and the uuid of the link to set it */
    private function invite(string $email): array
    {
        $user = User::firstOrCreate(['email' => $email]);
        $link = app(UserService::class)->passwordLink($user);
        $this->assertMatchesRegularExpression('~^http://[^/]+/set-password#[0-9a-f-]{36}$~', $link);
        return [$user, Str::after($link, '#')];
    }

    private function setPassword(?string $uuid, string $password, ?string $repeated = null)
    {
        return $this->from('/set-password')->post('/set-password', ['token' => $uuid, 'password' => $password, 'password_confirmation' => $repeated ?? $password]);
    }

    private function assertRefused(?string $uuid, string $password = 'battery staple'): void
    {
        $this->setPassword($uuid, $password)->assertRedirect('/set-password')->assertSessionHasErrors(['link' => trans('auth.link')]);
    }

    private function google(array $account): void
    {
        Socialite::shouldReceive('driver->user')->andReturn((new GoogleUser())->setRaw($account)->map(['email' => $account['email']]));
    }
}
