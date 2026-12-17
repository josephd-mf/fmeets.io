<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiWriteEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_organisation_can_be_created_updated_and_deleted(): void
    {
        $response = $this->postJson('/api/v1/organisations', [
            'name' => 'Original organisation',
            'town_city' => 'London',
            'post_code' => 'E1 1AA',
        ])->assertOk()->assertJsonPath('name', 'Original organisation');

        $id = $response->json('id');
        $this->putJson("/api/v1/organisations/{$id}", ['name' => 'Updated organisation'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated organisation');
        $this->patchJson("/api/v1/organisations/{$id}", ['town_city' => 'Bristol'])
            ->assertOk()
            ->assertJsonPath('town_city', 'Bristol');
        $this->assertDatabaseHas('organisations', ['id' => $id, 'name' => 'Updated organisation', 'town_city' => 'Bristol']);

        $this->deleteJson("/api/v1/organisations/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('organisations', ['id' => $id]);
    }

    public function test_user_can_be_created_updated_and_deleted(): void
    {
        $response = $this->postJson('/api/v1/users', [
            'name' => 'Original user',
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertOk()->assertJsonPath('name', 'Original user')->assertJsonMissingPath('password');

        $id = $response->json('id');
        $this->assertTrue(Hash::check('password', User::findOrFail($id)->password));
        $this->putJson("/api/v1/users/{$id}", ['name' => 'Updated user'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated user');
        $this->patchJson("/api/v1/users/{$id}", ['email' => 'updated@example.com'])
            ->assertOk()
            ->assertJsonPath('email', 'updated@example.com');
        $this->assertDatabaseHas('users', ['id' => $id, 'name' => 'Updated user', 'email' => 'updated@example.com']);

        $this->deleteJson("/api/v1/users/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_updates_and_deletes_return_not_found_for_missing_resources(): void
    {
        foreach (['organisations', 'users'] as $resource) {
            $this->putJson("/api/v1/{$resource}/999", ['name' => 'Updated'])->assertNotFound();
            $this->patchJson("/api/v1/{$resource}/999", ['name' => 'Updated'])->assertNotFound();
            $this->deleteJson("/api/v1/{$resource}/999")->assertNotFound();
        }
    }
}
