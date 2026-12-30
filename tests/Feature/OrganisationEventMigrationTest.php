<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrganisationEventMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_deferred_migration_adds_the_missing_column_and_foreign_key(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['organisation_id']);
            $table->dropColumn('organisation_id');
        });

        $original = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_034812_add_organisation_id_to_event.php');
        $original->up();
        $this->assertFalse(Schema::hasColumn('events', 'organisation_id'));

        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');
        $migration->up();
        $this->assertTrue(Schema::hasColumn('events', 'organisation_id'));
        $this->assertSame('organisations', $this->organisationKey()['foreign_table']);
    }

    public function test_deferred_migration_recovers_a_partial_column_and_preserves_existing_relationships(): void
    {
        $event = Event::factory()->create();
        Schema::table('events', fn (Blueprint $table) => $table->dropForeign(['organisation_id']));
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');

        $migration->up();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organisation_id' => $event->organisation_id]);
        $this->assertSame('organisations', $this->organisationKey()['foreign_table']);

        $migration->up();
        $this->assertCount(1, collect(Schema::getForeignKeys('events'))
            ->filter(fn (array $key) => $key['columns'] === ['organisation_id']));
    }

    public function test_deferred_migration_preserves_an_existing_cascading_foreign_key(): void
    {
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');
        $migration->up();

        $this->assertSame('cascade', $this->organisationKey()['on_delete']);
    }

    public function test_deferred_migration_rejects_an_unexpected_foreign_key(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['organisation_id']);
            $table->foreign('organisation_id')->references('id')->on('users');
        });
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');

        try {
            $migration->up();
            $this->fail('The migration accepted an unexpected foreign key.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Unexpected events organisation foreign keys', $exception->getMessage());
        }

        $this->assertSame('users', $this->organisationKey()['foreign_table']);
    }

    public function test_deferred_migration_rejects_orphan_events(): void
    {
        $event = Event::factory()->create();
        Schema::table('events', fn (Blueprint $table) => $table->dropForeign(['organisation_id']));
        DB::table('events')->where('id', $event->id)->update(['organisation_id' => 99999]);
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');

        try {
            $migration->up();
            $this->fail('The migration accepted an orphan event.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Events reference missing organisations', $exception->getMessage());
        }

        $this->assertNull($this->organisationKey());
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organisation_id' => 99999]);
    }

    public function test_deferred_migration_rejects_events_without_organisation_ids(): void
    {
        $event = Event::factory()->create();
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['organisation_id']);
            $table->dropColumn('organisation_id');
        });
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_140000_add_events_organisation_foreign_key.php');

        try {
            $migration->up();
            $this->fail('The migration accepted events without organisation IDs.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Events exist without an organisation ID', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasColumn('events', 'organisation_id'));
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_migration_handles_a_missing_foreign_key_and_preserves_events(): void
    {
        $event = Event::factory()->create();
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_27_020000_cascade_organisation_event_deletion.php');
        Schema::table('events', fn (Blueprint $table) => $table->dropForeign(['organisation_id']));

        $migration->up();
        $this->assertDatabaseHas('events', ['id' => $event->id]);
        $this->assertSame('cascade', $this->organisationKey()['on_delete']);
        $migration->up();
        DB::table('organisations')->where('id', $event->organisation_id)->delete();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_migration_rejects_orphan_events_without_changing_the_schema(): void
    {
        $event = Event::factory()->create();
        Schema::table('events', fn (Blueprint $table) => $table->dropForeign(['organisation_id']));
        DB::table('events')->where('id', $event->id)->update(['organisation_id' => 99999]);
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_27_020000_cascade_organisation_event_deletion.php');

        try {
            $migration->up();
            $this->fail('The migration accepted an orphan event.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Events reference missing organisations', $exception->getMessage());
        }

        $this->assertNull($this->organisationKey());
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organisation_id' => 99999]);
    }

    public function test_migration_rollback_restores_restrictive_delete_rule(): void
    {
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_27_020000_cascade_organisation_event_deletion.php');
        $migration->down();
        $this->assertContains($this->organisationKey()['on_delete'], ['restrict', 'no action']);
        $migration->up();
        $this->assertSame('cascade', $this->organisationKey()['on_delete']);
    }

    private function organisationKey(): ?array
    {
        return collect(Schema::getForeignKeys('events'))
            ->first(fn (array $key) => $key['columns'] === ['organisation_id']);
    }
}
