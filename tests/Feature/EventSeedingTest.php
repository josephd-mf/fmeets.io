<?php

namespace Tests\Feature;

use App\Models\Event;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EventSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventSeedingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
    }

    public function test_event_factory_creates_an_event_without_a_name(): void
    {
        $event = Event::factory()->create();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $event->user_id,
            'organisation_id' => $event->organisation_id,
        ]);
        $this->assertNotEmpty($event->description);
        $this->assertNotNull($event->event_end);
        $this->assertGreaterThanOrEqual($event->event_start, $event->event_end);
        $this->assertFalse(Schema::hasColumn('events', 'name'));
        $this->assertFalse(Schema::hasColumn('events', 'post_code'));
        $this->assertDatabaseHas('users', ['id' => $event->user_id]);
        $this->assertDatabaseHas('organisations', ['id' => $event->organisation_id]);
    }

    public function test_event_seeder_creates_events_with_related_records(): void
    {
        $this->seed(EventSeeder::class);

        $this->assertDatabaseCount('events', 30);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('organisations', 5);
        $this->assertSame(0, Event::whereNull('description')->orWhereNull('event_end')->count());
    }

    public function test_database_seeder_creates_events(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('events', 30);
        $this->assertDatabaseCount('users', 21);
        $this->assertDatabaseCount('organisations', 10);
    }
}
