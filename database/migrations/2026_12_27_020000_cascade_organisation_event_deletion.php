<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setDeleteRule(true);
    }

    public function down(): void
    {
        $this->setDeleteRule(false);
    }

    private function setDeleteRule(bool $cascade): void
    {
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

        $existing = $keys->first();
        if ($existing && ($cascade ? $existing['on_delete'] === 'cascade' : in_array($existing['on_delete'], ['restrict', 'no action'], true))) {
            return;
        }

        Schema::table('events', function (Blueprint $table) use ($existing, $cascade) {
            if ($existing) {
                $table->dropForeign($existing['name'] ?? ['organisation_id']);
            }
            $foreign = $table->foreign('organisation_id')->references('id')->on('organisations');
            if ($existing) {
                $foreign->onUpdate($existing['on_update']);
            }
            if ($cascade) {
                $foreign->cascadeOnDelete();
            }
        });
    }
};
