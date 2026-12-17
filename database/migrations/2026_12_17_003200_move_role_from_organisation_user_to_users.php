<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('User');
        });

        Schema::table('organisation_user', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('organisation_user', function (Blueprint $table) {
            $table->string('role')->default('User');
        });

        DB::table('organisation_user')->update([
            'role' => DB::table('users')
                ->select('role')
                ->whereColumn('users.id', 'organisation_user.user_id'),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
