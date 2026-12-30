<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'organisation_id')) {
            if (DB::table('events')->exists()) {
                throw new RuntimeException('Events exist without an organisation ID. Assign organisations before applying this migration.');
            }

            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('organisation_id');
            });
        }

        $keys = collect(Schema::getForeignKeys('events'))
            ->filter(fn (array $key) => in_array('organisation_id', $key['columns'], true))
            ->values();

        if ($keys->count() > 1 || ($keys->isNotEmpty() && (
            $keys[0]['columns'] !== ['organisation_id']
            || $keys[0]['foreign_table'] !== 'organisations'
            || $keys[0]['foreign_columns'] !== ['id']
        ))) {
            throw new RuntimeException('Unexpected events organisation foreign keys. Resolve them before applying this migration.');
        }

        $orphansExist = DB::table('events')
            ->leftJoin('organisations', 'events.organisation_id', '=', 'organisations.id')
            ->whereNotNull('events.organisation_id')
            ->whereNull('organisations.id')
            ->exists();
        if ($orphansExist) {
            throw new RuntimeException('Events reference missing organisations. Resolve them before applying this migration.');
        }

        if ($keys->isEmpty()) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreign('organisation_id')->references('id')->on('organisations');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot be rolled back safely because the organisation relationship may predate it.');
    }
};
