<?php

namespace Tests\Feature;

use App\Models\PendingRegistration;
use App\Models\SocialIdentity;
use App\Models\User;
use App\Notifications\VerifyRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_discord_and_telegram_sign_in_and_account_linking_are_disabled(): void
    {
        $this->get('/login')
            ->assertSee('Continue with Google')
            ->assertDontSee('Continue with Discord')
            ->assertDontSee('Continue with Telegram');
        $this->get('/auth/discord/redirect')->assertNotFound();
        $this->get('/auth/discord/callback')->assertNotFound();
        $this->get('/auth/telegram/redirect')->assertNotFound();
        $this->get('/auth/telegram/callback')->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get('/account/connections')
            ->assertSee('Connect Google')
            ->assertDontSee('Connect Discord')
            ->assertDontSee('Connect Telegram');
        $this->post('/account/connections/discord')->assertNotFound();
        $this->post('/account/connections/telegram')->assertNotFound();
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

    public function test_google_callback_requires_correct_session(): void
    {
        $this->get('/auth/google/callback')->assertForbidden();
    }

    private function mockProfile(string $driver, SocialUser $user, int $times = 1): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->times($times)->andReturn($user);
        Socialite::shouldReceive('driver')->with($driver)->times($times)->andReturn($provider);
    }
}
