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
        }

        // Add missing columns
        Schema::table('organisation_channels', function (Blueprint $table) {
            $table->foreignId('organisation_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('platform', 30);
            $table->string('external_id', 100);
            $table->string('name')->nullable();
            $table->string('linked_by_external_user_id', 100)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->unique(['platform', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('organisation_channels', function (Blueprint $table) {
            $table->dropForeign(['organisation_id']);
            $table->dropUnique(['platform', 'external_id']);

            $table->dropColumn([
                'organisation_id',
                'platform',
                'external_id',
                'name',
                'linked_by_external_user_id',
                'verified_at',
                'is_active',
            ]);
        });

        Schema::rename(
            'organisation_channels',
            '_organisation_channel'
        );
    }
};