<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
            Schema::create('organisation_channel', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organisation_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('platform', 30);

            $table->string('external_id', 100);

            $table->string('name')->nullable();

            $table->string('linked_by_external_user_id', 100)->nullable();

            $table->timestamp('verified_at')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['platform', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('_organisation_channel');
    }
};
