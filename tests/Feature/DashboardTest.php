<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\PendingEmailChange;
use App\Models\User;
use App\Notifications\VerifyEmailChange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_management_require_authentication_and_support_both_roles(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login');
        $this->get('/dashboard/organisations/create')->assertRedirect('/login');

        foreach (['User', 'Admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Create organisation');
            $this->get('/account')->assertOk()->assertSee('Manage account');
            $this->get('/dashboard/organisations/create')->assertOk();
        }
    }

    public function test_creator_can_create_manage_and_list_organisation_but_members_cannot(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['role' => 'Admin']);
        $data = ['name' => 'Test group', 'town_city' => 'Leeds', 'post_code' => 'LS1', 'created_by' => $member->id];
        $this->actingAs($owner)->post('/dashboard/organisations', $data)->assertRedirect();
        $organisation = Organisation::where('name', 'Test group')->firstOrFail();
        $this->assertSame($owner->id, $organisation->created_by);
        $this->assertDatabaseHas('organisation_user', ['organisation_id' => $organisation->id, 'user_id' => $owner->id]);
        $organisation->users()->attach($member);
        $base = '/dashboard/organisations/'.$organisation->id;
        $this->get('/dashboard')->assertSee('Test group');
        $this->get($base)->assertOk()->assertSee('Embed events');
        $this->get($base.'/edit')->assertOk();
        $this->patch($base, ['name' => 'Updated group', 'town_city' => 'York', 'post_code' => 'YO1'])->assertRedirect();
        $this->assertDatabaseHas('organisations', ['id' => $organisation->id, 'name' => 'Updated group']);

        $this->actingAs($member)->get('/dashboard')->assertDontSee('Updated group');
        $this->get($base)->assertNotFound();
        $this->get($base.'/edit')->assertNotFound();
        $this->patch($base, ['name' => 'Stolen'])->assertNotFound();
        $this->post($base.'/association')->assertNotFound();
        $this->post($base.'/events', [])->assertNotFound();
        $this->assertDatabaseHas('organisations', ['id' => $organisation->id, 'name' => 'Updated group']);
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('association_codes', 0);
    }

    public function test_association_code_is_only_shown_once_and_stored_hashed(): void
    {
        $owner = User::factory()->create();
        $organisation = Organisation::factory()->create()->forceFill(['created_by' => $owner->id]);
        $organisation->save();
        $url = '/dashboard/organisations/'.$organisation->id;
        $response = $this->actingAs($owner)->post($url.'/association')->assertRedirect($url);
        $code = $response->getSession()->get('association.code');
        $this->assertNotEmpty($code);
        $this->assertSame(hash('sha256', $code), Association::firstOrFail()->code_hash);
        $this->get($url)->assertSee($code);
        $this->get($url)->assertDontSee($code);
    }

    public function test_only_creator_can_remove_an_organisation_and_its_events(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['role' => 'Admin']);
        $organisation = Organisation::factory()->create();
        $organisation->forceFill(['created_by' => $owner->id])->save();
        $organisation->users()->attach([$owner->id, $member->id]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id, 'user_id' => $owner->id]);
        $otherEvent = Event::factory()->create();
        $channel = $organisation->channels()->create(['platform' => 'discord', 'external_id' => 'removal-test']);
        $association = Association::create([
            'organisation_id' => $organisation->id, 'created_by' => $owner->id,
            'code_hash' => hash('sha256', 'test-code'), 'expires_at' => now()->addMinutes(30),
        ]);
        $url = '/dashboard/organisations/'.$organisation->id;

        $this->get($url.'/remove')->assertRedirect('/login');
        $this->delete($url)->assertRedirect('/login');
        $this->actingAs($member)->get($url.'/remove')->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        $this->actingAs($owner)->get($url)->assertSee('Remove organisation');
        $this->get($url.'/remove')->assertOk()
            ->assertSee('permanently deletes all of its events from the site')
            ->assertSee('This cannot be undone.')->assertSee('Cancel');
        $this->delete($url)->assertRedirect('/dashboard')->assertSessionHas('status');
        $this->assertDatabaseMissing('organisations', ['id' => $organisation->id]);
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseMissing('organisation_user', ['organisation_id' => $organisation->id]);
        $this->assertDatabaseMissing('organisation_channels', ['id' => $channel->id]);
        $this->assertDatabaseMissing('association_codes', ['id' => $association->id]);
        $this->assertDatabaseHas('events', ['id' => $otherEvent->id]);
        $this->assertDatabaseHas('organisations', ['id' => $otherEvent->organisation_id]);
        $this->get('/embed/organisations/'.$organisation->id)->assertNotFound();
    }

    public function test_event_creation_normalizes_dates_and_embed_shows_only_current_and_upcoming_events(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 10)->setTime(12, 0));
        $owner = User::factory()->create();
        $organisation = Organisation::factory()->create(['admin_email' => 'private@example.com']);
        $organisation->forceFill(['created_by' => $owner->id])->save();
        $url = '/dashboard/organisations/'.$organisation->id;
        $this->actingAs($owner)->post($url.'/events', [
            'description' => 'Already ended', 'event_start' => '2027-01-10T09:00', 'event_end' => '2027-01-10T10:00',
        ])->assertRedirect($url);
        $this->post($url.'/events', [
            'description' => '<script>alert(1)</script>', 'event_start' => '2027-01-10T11:00', 'event_end' => '2027-01-10T13:00',
            'user_id' => 999,
        ])->assertRedirect($url);
        $this->post($url.'/events', [
            'description' => 'Future event', 'event_start' => '2027-02-01T10:00', 'event_end' => '2027-02-01T11:00',
        ])->assertRedirect($url);
        $this->post($url.'/events', [
            'description' => 'Invalid', 'event_start' => '2027-02-01T11:00', 'event_end' => '2027-02-01T10:00',
        ])->assertSessionHasErrors('event_end');
        $this->assertDatabaseHas('events', ['description' => 'Already ended', 'event_end' => '2027-01-10 10:00:00']);
        $this->assertDatabaseHas('events', ['description' => '<script>alert(1)</script>', 'user_id' => $owner->id]);
        Event::factory()->create(['description' => 'Other group event']);
        auth()->logout();
        $this->get('/embed/organisations/'.$organisation->id)->assertOk()
            ->assertSee('Future event')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('Already ended')
            ->assertDontSee('Other group event')->assertDontSee('private@example.com')
            ->assertHeaderMissing('X-Frame-Options');
    }

    public function test_account_name_and_password_changes_validate_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user)->patch('/account', ['name' => 'New name', 'role' => 'Admin'])->assertRedirect();
        $this->assertSame('New name', $user->fresh()->name);
        $this->assertSame('User', $user->fresh()->role);
        $this->post('/account/password', [
            'current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->post('/account/password', [
            'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_email_change_requires_same_user_and_valid_one_time_signed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);
        $other = User::factory()->create();
        $this->actingAs($user)->post('/account/email', ['email' => 'New@Example.com'])->assertRedirect();
        Notification::assertSentOnDemand(VerifyEmailChange::class);
        $change = PendingEmailChange::firstOrFail();
        $url = URL::temporarySignedRoute('account.email.verify', $change->expires_at, ['change' => $change->id]);
        $this->assertSame('old@example.com', $user->fresh()->email);
        $this->get($url.'&extra=1')->assertForbidden();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs($user)->get($url)->assertRedirect('/account');
        $this->assertSame('new@example.com', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get($url)->assertNotFound();
    }

    public function test_expired_superseded_and_taken_email_changes_cannot_be_applied(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);
        $this->actingAs($user)->post('/account/email', ['email' => 'first@example.com']);
        $first = PendingEmailChange::firstOrFail();
        $firstUrl = URL::temporarySignedRoute('account.email.verify', $first->expires_at, ['change' => $first->id]);
        $this->post('/account/email', ['email' => 'second@example.com']);
        $this->get($firstUrl)->assertNotFound();
        $change = PendingEmailChange::firstOrFail();
        $url = URL::temporarySignedRoute('account.email.verify', $change->expires_at, ['change' => $change->id]);
        User::factory()->create(['email' => 'second@example.com']);
        $this->get($url)->assertSessionHasErrors('email');
        $change->update(['expires_at' => now()->subSecond()]);
        $this->get($url)->assertForbidden();
        $this->assertSame('old@example.com', $user->fresh()->email);
    }
}
