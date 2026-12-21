<?php

namespace Tests\Feature;

use App\Models\Organisation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrganisationChannelMigrationTest extends TestCase
{
    use RefreshDatabase;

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
