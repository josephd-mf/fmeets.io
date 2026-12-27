<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use App\Services\OrganisationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_organisation_also_deletes_its_events(): void
    {
        $event = Event::factory()->create();
        $other = Event::factory()->create();

        app(OrganisationService::class)->delete($event->organisation_id);

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseHas('events', ['id' => $other->id]);
    }

    public function test_get_channels_returns_only_channels_for_the_organisation(): void
    {
        $organisation = Organisation::factory()->create();
        $otherOrganisation = Organisation::factory()->create();

        $first = $organisation->channels()->create([
            'platform' => 'discord',
            'external_id' => 'first',
        ]);
        $second = $organisation->channels()->create([
            'platform' => 'telegram',
            'external_id' => 'second',
        ]);
        $otherOrganisation->channels()->create([
            'platform' => 'discord',
            'external_id' => 'other',
        ]);

        $channels = app(OrganisationService::class)->getChannels($organisation->id);

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $channels->modelKeys());
        $this->assertTrue(app(OrganisationService::class)->getChannels(
            Organisation::factory()->create()->id
        )->isEmpty());
    }

    public function test_get_channels_throws_for_a_missing_organisation(): void
    {
        $this->expectException(ModelNotFoundException::class);

        app(OrganisationService::class)->getChannels(999);
    }
}
