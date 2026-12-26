<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use App\Services\EventService;
use App\Services\OrganisationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class ServicePaginationTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_event_query_returns_the_requested_page(): void
    {
        $events = Event::factory()->count(3)->create();

        $results = app(EventService::class)->query(perPage: 1, page: 2);

        $this->assertSame(2, $results['current_page']);
        $this->assertSame($events[1]->id, $results['data'][0]['id']);
    }

    public function test_event_endpoint_returns_the_requested_page(): void
    {
        $events = Event::factory()->count(3)->create();

        $this->getJson('/api/v1/events?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $events[1]->id)
            ->assertJsonMissingPath('first_page_url')
            ->assertJsonMissingPath('last_page_url')
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('next_page_url')
            ->assertJsonMissingPath('path')
            ->assertJsonMissingPath('prev_page_url');
    }

    public function test_event_endpoint_filters_by_channel_organisation_and_paginates(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create([
            'platform' => 'telegram', 'external_id' => '-100123', 'verified_at' => now(),
        ]);
        $events = Event::factory()->count(2)->create(['organisation_id' => $organisation->id]);
        Event::factory()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->getJson('/api/v1/events?external_id=-100123&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $events[1]->id);

        $this->getJson('/api/v1/events?external_id=-100123&organisation_id='.$organisation->id)
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_event_endpoint_rejects_invalid_channel_filters(): void
    {
        $organisation = Organisation::factory()->create();
        $channel = $organisation->channels()->create([
            'platform' => 'telegram', 'external_id' => 'channel', 'verified_at' => now(),
        ]);
        $other = Organisation::factory()->create();

        $this->getJson('/api/v1/events?external_id=')
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->getJson('/api/v1/events?external_id=unknown')
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->getJson('/api/v1/events?external_id=channel&organisation_id='.$other->id)
            ->assertUnprocessable()->assertJsonValidationErrors('organisation_id');
        $this->getJson('/api/v1/events?external_id=channel&organisation_id=')
            ->assertUnprocessable()->assertJsonValidationErrors('organisation_id');

        $channel->update(['is_active' => false]);
        $this->getJson('/api/v1/events?external_id=channel')->assertUnauthorized();
        $channel->update(['is_active' => true, 'verified_at' => null]);
        $this->getJson('/api/v1/events?external_id=channel')->assertUnauthorized();
    }

    public function test_organisation_query_returns_the_requested_page(): void
    {
        $organisations = Organisation::factory()->count(3)->create();

        $results = app(OrganisationService::class)->query(perPage: 1, page: 2);

        $this->assertSame(2, $results['current_page']);
        $this->assertSame($organisations[1]->id, $results['data'][0]['id']);
    }

    public function test_organisation_endpoint_returns_the_requested_page(): void
    {
        $organisations = Organisation::factory()->count(3)->create();

        $this->getJson('/api/v1/organisations?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $organisations[1]->id)
            ->assertJsonMissingPath('first_page_url')
            ->assertJsonMissingPath('last_page_url')
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('next_page_url')
            ->assertJsonMissingPath('path')
            ->assertJsonMissingPath('prev_page_url');
    }
}
