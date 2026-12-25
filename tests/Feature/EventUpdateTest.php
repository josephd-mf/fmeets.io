<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use App\Services\EventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class EventUpdateTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_matching_channel_can_update_its_organisations_event(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id]);

        $this->patchJson("/api/v1/events/{$event->id}", [
            'source' => 'discord', 'external_id' => 'channel', 'description' => 'Updated',
        ])->assertOk()->assertJsonPath('description', 'Updated')
            ->assertJsonPath('organisation_id', $organisation->id);

        $this->putJson("/api/v1/events/{$event->id}", [
            'source' => 'discord', 'external_id' => 'channel',
            'organisation_id' => $organisation->id, 'description' => 'Updated again',
        ])->assertOk()->assertJsonPath('description', 'Updated again');
        $this->assertDatabaseHas('events', [
            'id' => $event->id, 'organisation_id' => $organisation->id, 'description' => 'Updated again',
        ]);
    }

    public function test_other_organisations_and_event_transfers_are_rejected(): void
    {
        $organisation = Organisation::factory()->create();
        $other = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'shared', 'verified_at' => now(),
        ]);
        $other->channels()->create([
            'platform' => 'telegram', 'external_id' => 'other-channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id, 'description' => 'Original']);

        $this->patchJson("/api/v1/events/{$event->id}", [
            'source' => 'telegram', 'external_id' => 'other-channel', 'description' => 'Wrong organisation',
        ])->assertForbidden();
        $this->patchJson("/api/v1/events/{$event->id}", [
            'source' => 'discord', 'external_id' => 'shared',
            'organisation_id' => $other->id, 'description' => 'Moved',
        ])->assertUnprocessable()->assertJsonValidationErrors('organisation_id');
        $this->assertDatabaseHas('events', [
            'id' => $event->id, 'organisation_id' => $organisation->id, 'description' => 'Original',
        ]);
    }

    public function test_updates_require_an_active_verified_matching_channel(): void
    {
        $organisation = Organisation::factory()->create();
        $channel = $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id, 'description' => 'Original']);
        $url = "/api/v1/events/{$event->id}";
        $payload = ['source' => 'discord', 'external_id' => 'channel', 'description' => 'Updated'];

        $this->patchJson($url, ['description' => 'Updated'])->assertUnprocessable()
            ->assertJsonValidationErrors(['source', 'external_id']);
        $this->patchJson($url, array_merge($payload, ['external_id' => 'unknown']))
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->patchJson($url, array_merge($payload, ['source' => 'telegram']))
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $channel->update(['is_active' => false]);
        $this->patchJson($url, $payload)->assertUnauthorized();
        DB::table('organisation_channels')->where('id', $channel->id)->update([
            'is_active' => true, 'verified_at' => null,
        ]);
        $this->patchJson($url, $payload)->assertUnauthorized();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'description' => 'Original']);
    }

    public function test_service_cannot_bypass_channel_validation(): void
    {
        $event = Event::factory()->create();

        $this->expectException(ValidationException::class);
        app(EventService::class)->update($event->id, ['description' => 'Updated']);
    }
}
