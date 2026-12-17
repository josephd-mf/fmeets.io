<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_endpoint_returns_the_requested_page(): void
    {
        $users = User::factory()->count(3)->create();

        $this->getJson('/api/v1/users?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $users[1]->id);
    }
}
