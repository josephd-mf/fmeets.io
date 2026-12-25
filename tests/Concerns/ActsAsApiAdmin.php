<?php

namespace Tests\Concerns;

use App\Models\User;
use Laravel\Passport\Passport;
use League\OAuth2\Server\ResourceServer;

trait ActsAsApiAdmin
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(ResourceServer::class);
        Passport::actingAs(new User(['role' => 'Admin']));
    }
}
