<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class RecentEventsTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_returns_only_the_five_most_recent_events_for_the_channel_organisation(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'telegram', 'external_id' => '-100123', 'verified_at' => now(),
        ]);
        $other = Organisation::factory()->create();
        $other->channels()->create([
            'platform' => 'discord', 'external_id' => 'other', 'verified_at' => now(),
        ]);

        $events = collect();
        foreach (['2026-01-03', '2026-01-01', '2026-01-02', '2026-01-04', '2026-01-05', '2026-01-05'] as $date) {
            $events->push(Event::factory()->create([
                'organisation_id' => $organisation->id,
                'created_at' => $date.' 00:00:00',
                'event_start' => '2027-01-30 12:00:00',
                'event_end' => '2027-01-30 14:00:00',
            ]));
        }
        Event::factory()->create(['organisation_id' => $other->id, 'created_at' => '2028-01-01 00:00:00']);

        $response = $this->get('/api/v1/events/recent?external_id=-100123')->assertOk()->assertJsonCount(5);

        $this->assertSame(
            [$events[5]->id, $events[4]->id, $events[3]->id, $events[0]->id, $events[2]->id],
            array_column($response->json(), 'id')
        );
        $this->assertSame([
            'id' => $events[5]->id,
            'description' => $events[5]->description,
            'event_start' => '2027-01-30 12:00:00',
            'event_end' => '2027-01-30 14:00:00',
        ], $response->json('0'));
    }

    public function test_finds_channels_on_any_platform_without_a_platform_parameter(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'discord', 'external_id' => 'channel', 'verified_at' => now(),
        ]);
        $event = Event::factory()->create(['organisation_id' => $organisation->id]);

        $this->get('/api/v1/events/recent?external_id=channel')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $event->id);
    }

    public function test_validation_errors_are_json_without_an_accept_header(): void
    {
        $this->get('/api/v1/events/recent')
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->get('/api/v1/events/recent?external_id=unknown')
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
    }

    public function test_returns_fewer_than_five_events_when_the_organisation_has_fewer(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'telegram', 'external_id' => 'empty', 'verified_at' => now(),
        ]);

        $this->getJson('/api/v1/events/recent?external_id=empty')->assertOk()->assertExactJson([]);

        $event = Event::factory()->create(['organisation_id' => $organisation->id]);
        $this->getJson('/api/v1/events/recent?external_id=empty')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $event->id);
    }

    public function test_rejects_invalid_missing_inactive_and_unverified_channels(): void
    {
        $organisation = Organisation::factory()->create();
        $channel = $organisation->channels()->create([
            'platform' => 'telegram', 'external_id' => 'channel', 'is_active' => false, 'verified_at' => now(),
        ]);
        $this->getJson('/api/v1/events/recent')->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->getJson('/api/v1/events/recent?external_id=unknown')->assertUnprocessable()
            ->assertJsonValidationErrors('external_id');
        $this->get('/api/v1/events/recent?external_id=channel')
            ->assertUnauthorized()->assertJsonPath('message', 'The channel is inactive or unverified.');
        DB::table('organisation_channels')->where('id', $channel->id)->update([
            'is_active' => true, 'verified_at' => null,
        ]);
        $this->getJson('/api/v1/events/recent?external_id=channel')->assertUnauthorized();
        DB::table('organisation_channels')->where('id', $channel->id)->update(['verified_at' => 'not a timestamp']);
        $this->getJson('/api/v1/events/recent?external_id=channel')->assertUnauthorized();
    }
}
