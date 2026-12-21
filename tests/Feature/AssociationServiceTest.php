<?php

namespace Tests\Feature;

use App\Services\AssociationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AssociationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('association_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
        });
    }

    public function test_redeem_rejects_an_already_used_code(): void
    {
        DB::table('association_codes')->insert([
            ['id' => 1, 'code_hash' => hash('sha256', 'FIRST'), 'expires_at' => now()->addHour(), 'used_at' => now()],
            ['id' => 2, 'code_hash' => hash('sha256', 'SECOND'), 'expires_at' => now()->addHour(), 'used_at' => null],
        ]);

        $result = app(AssociationService::class)->redeemAssociation('FIRST', 'discord', 'channel');

        $this->assertFalse($result);
        $this->assertNull(DB::table('association_codes')->where('id', 2)->value('used_at'));
    }

    public function test_redeem_rejects_an_unknown_code(): void
    {
        $this->assertFalse(app(AssociationService::class)->redeemAssociation('UNKNOWN', 'discord', 'channel'));
    }
}
