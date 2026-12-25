<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class EventClashTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_returns_all_events_starting_on_the_requested_date(): void
    {
        $late = Event::factory()->create(['event_start' => '2027-01-30 23:59:59']);
        $early = Event::factory()->create(['event_start' => '2027-01-30 00:00:00']);
        $sameTime = Event::factory()->create(['event_start' => '2027-01-30 00:00:00']);
        Event::factory()->create(['event_start' => '2027-01-29 23:59:59', 'event_end' => '2027-01-30 10:00:00']);
        Event::factory()->create(['event_start' => '2027-01-31 00:00:00']);
        Event::factory()->create(['event_start' => '2028-01-30 00:00:00']);

        foreach (['2027-01-30', '1/30/2027', '2027-01-30T23:30:00-05:00'] as $date) {
            $response = $this->getJson('/api/v1/events/clash?'.http_build_query(['date' => $date]))
                ->assertOk()->assertJsonCount(3);

            $this->assertSame([$early->id, $sameTime->id, $late->id], array_column($response->json(), 'id'));
            $response->assertJsonPath('0.description', $early->description);
        }
    }

    public function test_can_exclude_the_event_being_edited_and_returns_an_empty_array(): void
    {
        $event = Event::factory()->create(['event_start' => '2027-01-30 12:00:00']);
        $other = Event::factory()->create(['event_start' => '2027-01-30 13:00:00']);

        $this->getJson("/api/v1/events/clash?date=2027-01-30&exclude_id={$event->id}")
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $other->id);
        $this->getJson("/api/v1/events/clash?date=2027-01-30&exclude_id={$other->id}")
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $event->id);
        $this->getJson('/api/v1/events/clash?date=2027-02-01')
            ->assertOk()->assertExactJson([]);
    }

    public function test_invalid_parameters_return_json_validation_errors(): void
    {
        $this->get('/api/v1/events/clash')->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson('/api/v1/events/clash?date=2027-02-30')
            ->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson('/api/v1/events/clash?date=2027-01-30&exclude_id=0')
            ->assertUnprocessable()->assertJsonValidationErrors('exclude_id');
    }
}
