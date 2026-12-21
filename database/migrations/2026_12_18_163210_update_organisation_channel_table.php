<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename the existing table
        if (Schema::hasTable('_organisation_channel')) {
            Schema::rename(
                '_organisation_channel',
                'organisation_channels'
            );
        } elseif (Schema::hasTable('organisation_channel')) {
            Schema::rename(
                'organisation_channel',
                'organisation_channels'
            );
        } elseif (!Schema::hasTable('organisation_channels')) {
            throw new \RuntimeException('Organisation channel table does not exist.');
        }

        $missingColumns = array_diff([
            'organisation_id', 'platform', 'external_id', 'name',
            'linked_by_external_user_id', 'verified_at', 'is_active',
        ], Schema::getColumnListing('organisation_channels'));
        $missingUnique = !Schema::hasIndex('organisation_channels', ['platform', 'external_id'], 'unique');

        if ($missingColumns || $missingUnique) {
            Schema::table('organisation_channels', function (Blueprint $table) use ($missingColumns, $missingUnique) {
                if (in_array('organisation_id', $missingColumns, true)) {
                    $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
                }
                if (in_array('platform', $missingColumns, true)) {
                    $table->string('platform', 30);
                }
                if (in_array('external_id', $missingColumns, true)) {
                    $table->string('external_id', 100);
                }
                if (in_array('name', $missingColumns, true)) {
                    $table->string('name')->nullable();
                }
                if (in_array('linked_by_external_user_id', $missingColumns, true)) {
                    $table->string('linked_by_external_user_id', 100)->nullable();
                }
                if (in_array('verified_at', $missingColumns, true)) {
                    $table->timestamp('verified_at')->nullable();
                }
                if (in_array('is_active', $missingColumns, true)) {
                    $table->boolean('is_active')->default(true);
                }
                if ($missingUnique) {
                    $table->unique(['platform', 'external_id']);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::rename(
            'organisation_channels',
            'organisation_channel'
        );
    }
};