<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_ongoing_and_next_week_events_with_organisation_address(): void
    {
        $this->travelTo(now()->startOfDay());
        $organisation = Organisation::factory()->create([
            'name' => 'Fur Friends',
            'address_1' => '1 Example Road',
            'town_city' => 'Birmingham',
            'post_code' => 'B1 1AA',
            'admin_email' => 'private@example.com',
        ]);
        Event::factory()->create([
            'organisation_id' => $organisation->id,
            'description' => 'Upcoming meet',
            'event_start' => now()->addDay(),
            'event_end' => now()->addDays(2),
        ]);
        Event::factory()->create([
            'organisation_id' => $organisation->id,
            'description' => 'Ongoing meet',
            'event_start' => now()->subDay(),
            'event_end' => now()->addHour(),
        ]);
        Event::factory()->create([
            'organisation_id' => $organisation->id,
            'description' => 'Past meet',
            'event_start' => now()->subDays(2),
            'event_end' => now()->subDay(),
        ]);
        Event::factory()->create([
            'organisation_id' => $organisation->id,
            'description' => 'Later meet',
            'event_start' => now()->addWeek(),
            'event_end' => now()->addWeek()->addHour(),
        ]);

        $this->get('/')->assertOk()
            ->assertSeeText('Upcoming meet')->assertSeeText('Ongoing meet')
            ->assertSeeText(now()->addDay()->format('D, j M Y H:i'))
            ->assertSeeText('Fur Friends')->assertSeeText('1 Example Road')
            ->assertDontSee('Past meet')->assertDontSee('Later meet')->assertDontSee('private@example.com')
            ->assertSee('login-dialog')
            ->assertSeeText('What is Furmeets.io?')
            ->assertSeeText('helps the furry community find and share meetups and events')
            ->assertSee(route('privacy'))->assertSee(route('terms'))
            ->assertSeeText('Privacy policy')->assertSeeText('Terms of service');
    }

    public function test_privacy_and_terms_pages_are_available_and_link_back_to_the_homepage(): void
    {
        $this->get(route('privacy'))->assertOk()
            ->assertSeeText('Privacy policy')
            ->assertSeeText('Google Maps services')
            ->assertSee(route('home'));

        $this->get(route('terms'))->assertOk()
            ->assertSeeText('Terms of service')
            ->assertSeeText('Your content')
            ->assertSee(route('home'));
    }

    public function test_organisation_search_returns_only_public_fields_and_validates_input(): void
    {
        Organisation::factory()->create(['name' => 'Fur Friends', 'town_city' => 'Birmingham']);
        Organisation::factory()->create(['name' => 'Other Group']);

        $this->getJson(route('organisations.search', ['q' => 'Friends']))
            ->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Fur Friends')
            ->assertJsonPath('0.town_city', 'Birmingham')
            ->assertJsonPath('0.logo_url', asset('logo.png'))
            ->assertJsonMissingPath('0.logo_path')
            ->assertJsonMissingPath('0.admin_email')
            ->assertJsonMissingPath('0.address_1');
        $this->getJson(route('organisations.search', ['q' => 'F']))->assertUnprocessable();
    }

    public function test_organisation_logo_is_available_in_search_and_map_events(): void
    {
        $organisation = Organisation::factory()->create(['name' => 'Logo group']);
        $organisation->forceFill(['logo_path' => 'organisation-logos/example.png'])->save();
        Event::factory()->create([
            'organisation_id' => $organisation->id,
            'event_start' => now()->addHour(),
            'event_end' => now()->addHours(2),
        ]);
        $url = Organisation::logoUrl($organisation->logo_path);
        $this->getJson(route('organisations.search', ['q' => 'Logo group']))
            ->assertOk()->assertJsonPath('0.logo_url', $url)->assertJsonMissingPath('0.logo_path');
        $this->get('/')->assertOk()->assertSee($url)
            ->assertViewHas('events', fn ($events) => $events->contains(fn ($event) => $event['logoUrl'] === $url));
    }

    public function test_failed_login_reopens_modal_without_retaining_password(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);
        $this->from('/')->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/')->assertSessionHasErrors('email');
        $this->get('/')->assertSee('openLogin: true', false)
            ->assertSee($user->email)->assertDontSee('wrong-password');
    }

    public function test_password_reset_flow_sends_a_link_and_resets_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'old-password']);

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()->assertSee($user->email);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'new-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_request_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();
        $message = 'If an account exists, a reset link will be sent unless one was recently requested. Please check your email.';
        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertSessionHas('status', $message);
        Notification::assertNothingSent();

        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', $message);
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', $message);
    }
}
