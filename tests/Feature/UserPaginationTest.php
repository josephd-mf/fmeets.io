<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class UserPaginationTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

    public function test_users_endpoint_returns_the_requested_page(): void
    {
        $users = User::factory()->count(3)->create();

        $this->getJson('/api/v1/users?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.0.id', $users[1]->id);
    }

    public function test_users_endpoint_filters_by_role_and_returns_it_directly(): void
    {
        User::factory()->create();
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->getJson('/api/v1/users?role=Admin')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $admin->id)
            ->assertJsonPath('data.0.role', 'Admin')
            ->assertJsonMissingPath('links');
    }

    public function test_user_query_sorts_by_role_without_changing_pagination(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'Admin']);
        $service = app(UserService::class);

        $firstPage = $service->query(sortBy: 'role', perPage: 1);
        $secondPage = $service->query(sortBy: 'role', perPage: 1, page: 2);

        $this->assertSame($admin->id, $firstPage['data'][0]['id']);
        $this->assertSame('Admin', $firstPage['data'][0]['role']);
        $this->assertSame($user->id, $secondPage['data'][0]['id']);
        $this->assertSame('User', $secondPage['data'][0]['role']);
        $this->assertSame(2, $secondPage['current_page']);
        $this->assertSame(2, $secondPage['total']);
    }
}
