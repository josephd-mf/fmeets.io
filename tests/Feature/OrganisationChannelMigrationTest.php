<?php

namespace Tests\Feature;

use App\Models\Organisation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class OrganisationChannelMigrationTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_external_ids_are_unique_across_platforms_and_organisations(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create(['platform' => 'telegram', 'external_id' => 'shared']);

        foreach ([$organisation, Organisation::factory()->create()] as $other) {
            try {
                $other->channels()->create(['platform' => 'discord', 'external_id' => 'shared']);
                $this->fail('A duplicate external ID was accepted.');
            } catch (UniqueConstraintViolationException $exception) {
                $this->assertDatabaseCount('organisation_channels', 1);
            }
        }

        $organisation->channels()->create(['platform' => 'discord', 'external_id' => 'different']);
        $this->assertDatabaseCount('organisation_channels', 2);
    }

    public function test_unique_external_id_migration_rejects_existing_duplicates(): void
    {
        $migration = require database_path(
            'migrations'.DIRECTORY_SEPARATOR.'2026_12_25_000000_make_channel_external_id_unique.php'
        );
        $migration->down();

        $first = Organisation::factory()->create();
        $second = Organisation::factory()->create();
        $first->channels()->create(['platform' => 'discord', 'external_id' => 'shared']);
        $second->channels()->create(['platform' => 'telegram', 'external_id' => 'shared']);

        $this->get('/api/v1/events/recent?external_id=shared')
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Duplicate channel external IDs exist');
        $migration->up();
    }

    public function test_unique_external_id_migration_can_be_rolled_back_and_reapplied(): void
    {
        $migration = require database_path(
            'migrations'.DIRECTORY_SEPARATOR.'2026_12_25_000000_make_channel_external_id_unique.php'
        );

        $migration->down();
        $this->assertFalse(Schema::hasIndex('organisation_channels', ['external_id'], 'unique'));
        $migration->up();
        $this->assertTrue(Schema::hasIndex('organisation_channels', ['external_id'], 'unique'));
    }

    public function test_channel_table_rename_can_be_rolled_back_and_reapplied(): void
    {
        $migration = require database_path(
            'migrations'.DIRECTORY_SEPARATOR.'2026_12_18_163210_update_organisation_channel_table.php'
        );

        $organisation = Organisation::factory()->create();
        DB::table('organisation_channels')->insert([
            'organisation_id' => $organisation->id,
            'platform' => 'discord',
            'external_id' => 'channel',
        ]);

        $this->assertTrue(Schema::hasTable('organisation_channels'));
        $this->assertTrue(Schema::hasColumns('organisation_channels', [
            'organisation_id', 'platform', 'external_id', 'name',
            'linked_by_external_user_id', 'verified_at', 'is_active',
        ]));
        $this->assertTrue(Schema::hasIndex('organisation_channels', ['platform', 'external_id'], 'unique'));

        $migration->down();

        $this->assertFalse(Schema::hasTable('organisation_channels'));
        $this->assertTrue(Schema::hasColumns('organisation_channel', [
            'organisation_id', 'platform', 'external_id', 'linked_by_external_user_id',
        ]));
        $this->assertTrue(Schema::hasIndex('organisation_channel', ['platform', 'external_id'], 'unique'));
        $this->assertSame('channel', DB::table('organisation_channel')->value('external_id'));

        $migration->up();

        $this->assertTrue(Schema::hasTable('organisation_channels'));
        $this->assertTrue(Schema::hasIndex('organisation_channels', ['platform', 'external_id'], 'unique'));
        $this->assertSame('channel', DB::table('organisation_channels')->value('external_id'));
    }

    public function test_legacy_channel_table_receives_missing_columns(): void
    {
        Schema::rename('organisation_channels', 'organisation_channels_backup');
        Schema::create('_organisation_channel', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        $migration = require database_path(
            'migrations'.DIRECTORY_SEPARATOR.'2026_12_18_163210_update_organisation_channel_table.php'
        );
        $migration->up();

        $this->assertFalse(Schema::hasTable('_organisation_channel'));
        $this->assertTrue(Schema::hasColumns('organisation_channels', [
            'organisation_id', 'platform', 'external_id', 'name',
            'linked_by_external_user_id', 'verified_at', 'is_active',
        ]));
        $this->assertTrue(Schema::hasIndex('organisation_channels', ['platform', 'external_id'], 'unique'));
        $this->assertNotEmpty(Schema::getForeignKeys('organisation_channels'));
    }
}
