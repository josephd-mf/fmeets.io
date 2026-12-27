<?php

namespace Tests\Feature;

use App\Models\PendingRegistration;
use App\Models\SocialIdentity;
use App\Models\User;
use App\Notifications\VerifyRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_registration_requires_a_valid_one_time_verification_link(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'New Member', 'email' => 'member@example.com',
            'password' => 'strong-password', 'password_confirmation' => 'strong-password',
            'role' => 'Admin',
        ])->assertRedirect('/login')->assertSessionHas('status');
        $this->assertDatabaseCount('users', 0);
        $pending = PendingRegistration::firstOrFail();
        $this->assertTrue(Hash::check('strong-password', $pending->password));
        $this->assertNotSame('strong-password', $pending->password);
        Notification::assertSentOnDemand(VerifyRegistration::class);
        $url = URL::temporarySignedRoute('registration.verify', $pending->expires_at, ['registration' => $pending->id]);
        $this->get($url.'&extra=1')->assertForbidden();
        $this->get($url)->assertRedirect('/');
        $user = User::where('email', 'member@example.com')->firstOrFail();
        $this->assertSame('User', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->get($url)->assertNotFound();
    }

    public function test_expired_or_existing_email_registration_cannot_create_a_user(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'existing@example.com']);
        $this->from('/register')->post('/register', [
            'name' => 'Member', 'email' => 'EXISTING@example.com',
            'password' => 'strong-password', 'password_confirmation' => 'strong-password',
        ])->assertSessionHasErrors('email');
        $pending = PendingRegistration::create([
            'name' => 'Member', 'email' => 'new@example.com', 'password' => Hash::make('password'),
            'expires_at' => now()->subMinute(),
        ]);
        $url = URL::temporarySignedRoute('registration.verify', now()->addHour(), ['registration' => $pending->id]);
        $this->get($url)->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_provider_without_verified_email_must_verify_one_before_account_creation(): void
    {
        Notification::fake();
        $this->mockProfile('oidc_telegram', (new SocialUser)->setRaw([])->map([
            'id' => '12345', 'name' => 'Telegram member', 'email' => null,
        ]));
        $this->withSession(['social.flow' => ['provider' => 'telegram', 'user_id' => null]])
            ->get('/auth/telegram/callback')->assertRedirect(route('registration.social-email'));
        $this->assertGuest();
        $this->post('/register/email', ['name' => 'Telegram member', 'email' => 'telegram@example.com'])
            ->assertRedirect('/login');
        $this->assertDatabaseCount('users', 0);
        $pending = PendingRegistration::firstOrFail();
        $this->get(URL::temporarySignedRoute('registration.verify', $pending->expires_at, ['registration' => $pending->id]))
            ->assertRedirect('/');
        $this->assertDatabaseHas('social_identities', ['provider' => 'telegram', 'provider_id' => '12345']);
        $this->assertSame('User', auth()->user()->role);
    }

    public function test_unverified_provider_email_cannot_skip_verification(): void
    {
        $this->mockProfile('oidc_google', (new SocialUser)->setRaw(['email_verified' => false])->map([
            'id' => 'google-123', 'name' => 'Member', 'email' => 'member@example.com',
        ]));
        $this->withSession(['social.flow' => ['provider' => 'google', 'user_id' => null]])
            ->get('/auth/google/callback')->assertRedirect(route('registration.social-email'));
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_verified_provider_creates_a_user_and_later_signs_them_back_in(): void
    {
        $profile = (new SocialUser)->setRaw(['email_verified' => true])->map([
            'id' => 'google-123', 'name' => 'Member', 'email' => 'member@example.com',
        ]);
        $this->mockProfile('oidc_google', $profile, 2);
        $flow = ['social.flow' => ['provider' => 'google', 'user_id' => null]];
        $this->withSession($flow)->get('/auth/google/callback')->assertRedirect('/');
        $user = User::where('email', 'member@example.com')->firstOrFail();
        $this->assertSame('User', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->post('/logout');
        $this->withSession($flow)->get('/auth/google/callback')->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_provider_email_never_automatically_links_an_existing_account(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com', 'role' => 'Admin']);
        $this->mockProfile('oidc_google', (new SocialUser)->setRaw(['email_verified' => true])->map([
            'id' => 'google-123', 'email' => $admin->email, 'name' => 'Member',
        ]));
        $this->withSession(['social.flow' => ['provider' => 'google', 'user_id' => null]])
            ->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('social');
        $this->assertGuest();
        $this->assertDatabaseCount('social_identities', 0);
        $this->assertSame('Admin', $admin->fresh()->role);
    }

    public function test_authenticated_user_can_link_provider_but_not_one_owned_by_someone_else(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $other = User::factory()->create();
        SocialIdentity::create(['user_id' => $other->id, 'provider' => 'google', 'provider_id' => 'owned']);
        $this->mockProfile('oidc_google', (new SocialUser)->setRaw([])->map(['id' => 'owned']));
        $this->actingAs($admin)->withSession(['social.flow' => ['provider' => 'google', 'user_id' => $admin->id]])
            ->get('/auth/google/callback')->assertRedirect(route('connections'))->assertSessionHasErrors('social');
        $this->assertDatabaseCount('social_identities', 1);
    }

    public function test_linked_provider_signs_in_the_same_account_without_changing_role(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $profile = (new SocialUser)->setRaw([])->map(['id' => 'new-google']);
        $this->mockProfile('oidc_google', $profile, 2);
        $this->actingAs($admin)->withSession(['social.flow' => ['provider' => 'google', 'user_id' => $admin->id]])
            ->get('/auth/google/callback')->assertRedirect(route('connections'))->assertSessionHas('status');
        $this->assertDatabaseHas('social_identities', ['user_id' => $admin->id, 'provider' => 'google', 'provider_id' => 'new-google']);
        $this->post('/logout');
        $this->withSession(['social.flow' => ['provider' => 'google', 'user_id' => null]])
            ->get('/auth/google/callback')->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('Admin', $admin->fresh()->role);
    }

    public function test_discord_verified_email_can_create_an_account(): void
    {
        $profile = (new SocialUser)->setRaw(['verified' => true])->map([
            'id' => 'discord-1', 'email' => 'discord@example.com', 'name' => 'Discord member',
        ]);
        $driver = Mockery::mock();
        $driver->shouldReceive('enablePKCE')->once()->andReturnSelf();
        $driver->shouldReceive('user')->once()->andReturn($profile);
        Socialite::shouldReceive('driver')->with('discord')->once()->andReturn($driver);
        $this->withSession(['social.flow' => ['provider' => 'discord', 'user_id' => null]])
            ->get('/auth/discord/callback?iss=https%3A%2F%2Fdiscord.com')->assertRedirect('/');
        $this->assertDatabaseHas('social_identities', ['provider' => 'discord', 'provider_id' => 'discord-1']);
        $this->assertSame('User', auth()->user()->role);
    }

    public function test_real_provider_redirects_include_state_nonce_and_pkce_and_reject_bad_state(): void
    {
        $config = ['provider' => 'telegram', 'client_id' => '123', 'client_secret' => 'test-secret', 'redirect' => 'https://example.test/auth/telegram/callback'];
        config(['oidc.connections.telegram' => $config, 'services.oidc_telegram' => $config]);
        Cache::put('openidconnect_discovery_'.md5('https://oauth.telegram.org/.well-known/openid-configuration'), [
            'authorization_endpoint' => 'https://oauth.telegram.org/auth',
        ], 60);
        $response = $this->get('/auth/telegram/redirect')->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('state', $query);
        $this->assertArrayHasKey('nonce', $query);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->get('/auth/telegram/callback?code=example&state=wrong')
            ->assertRedirect('/login')->assertSessionHasErrors('social');
        $this->assertGuest();
    }

    public function test_callback_requires_correct_session_and_discord_issuer(): void
    {
        $this->get('/auth/google/callback')->assertForbidden();
        $this->withSession(['social.flow' => ['provider' => 'discord', 'user_id' => null]])
            ->get('/auth/discord/callback?iss=https%3A%2F%2Fwrong.example')->assertForbidden();
    }

    public function test_discord_redirect_requests_consent_and_pkce(): void
    {
        config(['services.discord' => [
            'client_id' => '123', 'client_secret' => 'test-secret',
            'redirect' => 'https://example.test/auth/discord/callback',
        ]]);
        $response = $this->get('/auth/discord/redirect')->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertArrayHasKey('state', $query);
        $this->assertStringContainsString('identify', $query['scope']);
        $this->assertNotSame('none', $query['prompt'] ?? null);
    }

    private function mockProfile(string $driver, SocialUser $user, int $times = 1): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->times($times)->andReturn($user);
        Socialite::shouldReceive('driver')->with($driver)->times($times)->andReturn($provider);
    }
}
