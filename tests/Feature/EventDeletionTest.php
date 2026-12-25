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

class EventDeletionTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_matching_channel_can_delete_its_organisations_event(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id]);

        $this->deleteJson("/api/v1/events/{$event->id}", [
            'source' => 'discord', 'external_id' => 'channel',
        ])->assertNoContent();

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_deletion_rejects_other_organisations_and_invalid_channels(): void
    {
        $organisation = Organisation::factory()->create();
        $other = Organisation::factory()->create();
        $channel = $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'shared', 'verified_at' => now(),
        ]);
        $other->channels()->create([
            'platform' => 'telegram', 'external_id' => 'other-channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id]);
        $url = "/api/v1/events/{$event->id}";
        $payload = ['source' => 'discord', 'external_id' => 'shared'];

        $this->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors(['source', 'external_id']);
        $this->deleteJson($url, ['source' => 'discord', 'external_id' => 'unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->deleteJson($url, ['source' => 'telegram', 'external_id' => 'other-channel'])->assertForbidden();
        $this->deleteJson($url, $payload + ['organisation_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('organisation_id');
        $channel->update(['is_active' => false]);
        $this->deleteJson($url, $payload)->assertUnauthorized();
        DB::table('organisation_channels')->where('id', $channel->id)->update([
            'is_active' => true, 'verified_at' => null,
        ]);
        $this->deleteJson($url, $payload)->assertUnauthorized();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organisation_id' => $organisation->id]);
    }

    public function test_service_cannot_bypass_channel_validation(): void
    {
        $event = Event::factory()->create();

        $this->expectException(ValidationException::class);
        app(EventService::class)->delete($event->id, []);
    }
}
