<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicatesExist = DB::table('organisation_channels')
            ->select('external_id')
            ->groupBy('external_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicatesExist) {
            throw new \RuntimeException('Duplicate channel external IDs exist. Resolve them before applying this migration.');
        }

        Schema::table('organisation_channels', function (Blueprint $table): void {
            $table->unique('external_id');
        });
    }

    public function down(): void
    {
        Schema::table('organisation_channels', function (Blueprint $table): void {
            $table->dropUnique(['external_id']);
        });
    }
};
