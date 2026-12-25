<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use App\Services\EventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_integrations_can_create_events(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'discord',
            'external_id' => '123456789012345678',
            'verified_at' => now(),
        ]);
        $organisation->channels()->create([
            'platform' => 'telegram',
            'external_id' => '-100123',
            'verified_at' => now(),
        ]);
        $payload = $this->eventPayload($organisation);

        $this->postJson('/api/v1/events', $payload + [
            'source' => 'discord', 'external_id' => '123456789012345678',
        ])->assertOk()
            ->assertJsonPath('organisation_id', $organisation->id)
            ->assertJsonPath('user_id', null);
        unset($payload['organisation_id']);
        $this->postJson('/api/v1/events', $payload + [
            'source' => 'telegram', 'external_id' => '-100123',
            'user_id' => User::factory()->create()->id,
        ])->assertOk()
            ->assertJsonPath('organisation_id', $organisation->id)
            ->assertJsonPath('user_id', null);
        $this->assertDatabaseCount('events', 2);
        $this->assertDatabaseHas('events', ['user_id' => null]);
    }

    public function test_web_event_requires_an_authenticated_session_not_a_submitted_user(): void
    {
        $payload = $this->eventPayload(Organisation::factory()->create());
        $submittedUser = User::factory()->create();

        $this->postJson('/api/v1/events', $payload + [
            'source' => 'web',
            'user_id' => $submittedUser->id,
        ])->assertUnauthorized();
        $this->assertDatabaseCount('events', 0);
    }

    public function test_web_event_uses_session_user_and_requires_csrf_token(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => StrictCsrfToken::class]);
        $user = User::factory()->create();
        $payload = $this->eventPayload(Organisation::factory()->create()) + ['source' => 'web'];

        $this->withSession([Auth::guard('web')->getName() => $user->id]);
        $session = $this->app['session']->driver();
        $sessionId = $session->getId();
        $token = $session->token();
        $session->save();
        Auth::forgetGuards();

        $this->withHeader('Origin', 'http://localhost')
            ->withCookie(config('session.cookie'), $sessionId)
            ->withCredentials()
            ->postJson('/api/v1/events', $payload)
            ->assertStatus(419);
        $this->assertDatabaseCount('events', 0);

        Auth::forgetGuards();
        $this->withHeader('X-CSRF-TOKEN', $token)
            ->postJson('/api/v1/events', $payload)
            ->assertOk()->assertJsonPath('user_id', $user->id)
            ->assertJsonMissingPath('source')->assertJsonMissingPath('external_id');
        $this->assertDatabaseHas('events', [
            'organisation_id' => $payload['organisation_id'],
            'user_id' => $user->id,
        ]);

        $payload['user_id'] = User::factory()->create()->id;
        Auth::forgetGuards();
        $this->postJson('/api/v1/events', $payload)
            ->assertOk()->assertJsonPath('user_id', $user->id);
        $this->assertDatabaseCount('events', 2);
    }

    public function test_non_web_source_requires_a_matching_organisation_platform_and_channel(): void
    {
        $organisation = Organisation::factory()->create();
        $other = Organisation::factory()->create();
        $organisation->channels()->create(['platform' => 'discord', 'external_id' => 'ours', 'verified_at' => now()]);
        $other->channels()->create(['platform' => 'discord', 'external_id' => 'theirs', 'verified_at' => now()]);
        $payload = $this->eventPayload($organisation);

        foreach ([
            ['source' => 'discord', 'external_id' => 'unknown'],
            ['source' => 'telegram', 'external_id' => 'ours'],
        ] as $source) {
            $this->postJson('/api/v1/events', $payload + $source)
                ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        }
        $this->postJson('/api/v1/events', $payload + ['source' => 'discord', 'external_id' => 'theirs'])
            ->assertUnprocessable()->assertJsonValidationErrors('organisation_id');
        $this->assertDatabaseCount('events', 0);
    }

    public function test_channel_lookup_uses_the_source_as_well_as_the_external_id(): void
    {
        $discordOrganisation = Organisation::factory()->create();
        $telegramOrganisation = Organisation::factory()->create();
        $discordOrganisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'discord-id', 'verified_at' => now(),
        ]);
        $telegramOrganisation->channels()->create([
            'platform' => 'telegram', 'external_id' => 'telegram-id', 'verified_at' => now(),
        ]);
        $payload = $this->eventPayload($discordOrganisation);
        unset($payload['organisation_id']);

        $this->postJson('/api/v1/events', $payload + ['source' => 'telegram', 'external_id' => 'discord-id'])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->postJson('/api/v1/events', $payload + ['source' => 'telegram', 'external_id' => 'telegram-id'])
            ->assertOk()->assertJsonPath('organisation_id', $telegramOrganisation->id);
        $this->assertDatabaseHas('events', ['organisation_id' => $telegramOrganisation->id]);
    }

    public function test_inactive_or_unverified_channels_are_unauthorized(): void
    {
        $organisation = Organisation::factory()->create();
        $channel = $organisation->channels()->create([
            'platform' => 'discord',
            'external_id' => 'channel',
            'is_active' => false,
            'verified_at' => now(),
        ]);
        $payload = $this->eventPayload($organisation) + ['source' => 'discord', 'external_id' => 'channel'];
        unset($payload['organisation_id']);

        $this->postJson('/api/v1/events', $payload)->assertUnauthorized();
        DB::table('organisation_channels')->where('id', $channel->id)->update([
            'is_active' => true,
            'verified_at' => null,
        ]);
        $this->postJson('/api/v1/events', $payload)->assertUnauthorized();
        DB::table('organisation_channels')->where('id', $channel->id)->update(['verified_at' => 'not a timestamp']);
        $this->postJson('/api/v1/events', $payload)->assertUnauthorized();
        $this->assertDatabaseCount('events', 0);
    }

    public function test_creation_rejects_missing_or_invalid_source_details(): void
    {
        $payload = $this->eventPayload(Organisation::factory()->create());

        $this->postJson('/api/v1/events', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('source');
        $this->postJson('/api/v1/events', $payload + ['source' => 'discord'])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->postJson('/api/v1/events', $payload + ['source' => 'discord', 'external_id' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $withoutOrganisation = $payload;
        unset($withoutOrganisation['organisation_id']);
        $this->postJson('/api/v1/events', $withoutOrganisation + [
            'source' => 'discord', 'external_id' => 'channel',
        ])->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->postJson('/api/v1/events', array_merge($payload, [
            'source' => 'discord', 'external_id' => 'channel', 'organisation_id' => 'invalid',
        ]))->assertUnprocessable()->assertJsonValidationErrors('organisation_id');
        $this->postJson('/api/v1/events', array_merge($payload, [
            'source' => 'discord', 'external_id' => 'channel', 'organisation_id' => 999,
        ]))->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->assertDatabaseCount('events', 0);
    }

    public function test_service_cannot_bypass_the_channel_check(): void
    {
        $payload = $this->eventPayload(Organisation::factory()->create());

        $this->expectException(ValidationException::class);
        app(EventService::class)->create($payload + ['source' => 'discord', 'external_id' => 'unknown']);
    }

    private function eventPayload(Organisation $organisation): array
    {
        return [
            'description' => 'Test event',
            'event_start' => '2026-12-22 12:00:00',
            'event_end' => '2026-12-22 14:00:00',
            'organisation_id' => $organisation->id,
        ];
    }
}

class StrictCsrfToken extends ValidateCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
