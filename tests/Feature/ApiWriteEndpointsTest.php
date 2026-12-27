<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Services\AssociationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;
use Tests\TestCase;
use Tests\Concerns\ActsAsApiAdmin;

class ApiWriteEndpointsTest extends TestCase
{
    use ActsAsApiAdmin, RefreshDatabase;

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

    public function test_association_can_be_redeemed_through_the_api_only_once(): void
    {
        $organisation = Organisation::factory()->create();
        $user = User::factory()->create();
        $association = app(AssociationService::class)->createAssociation([], $organisation, $user);
        $otherAssociation = app(AssociationService::class)->createAssociation(
            [],
            Organisation::factory()->create(),
            User::factory()->create()
        );
        $payload = [
            'code' => $association['code'],
            'platform' => 'discord',
            'external_id' => 'channel-123',
        ];

        $this->postJson('/api/v1/organisation-channels/redeem', $payload)
            ->assertOk()
            ->assertJsonPath('organisation_id', $organisation->id)
            ->assertJsonPath('platform', 'discord')
            ->assertJsonPath('external_id', 'channel-123');

        $this->assertDatabaseHas('organisation_channels', [
            'organisation_id' => $organisation->id,
            'external_id' => 'channel-123',
            'linked_by_external_user_id' => $user->id,
        ]);
        $this->assertNotNull(DB::table('association_codes')->where('id', $association['association_id'])->value('used_at'));
        $this->assertNull(DB::table('association_codes')->where('id', $otherAssociation['association_id'])->value('used_at'));
        $this->postJson('/api/v1/organisation-channels/redeem', $payload)->assertOk()->assertContent('false');
    }

    public function test_redeem_rejects_expired_codes_and_invalid_requests(): void
    {
        $association = app(AssociationService::class)->createAssociation(
            [],
            Organisation::factory()->create(),
            User::factory()->create()
        );
        DB::table('association_codes')->where('id', $association['association_id'])
            ->update(['expires_at' => now()->subMinute()]);

        $payload = [
            'code' => $association['code'],
            'platform' => 'telegram',
            'external_id' => 'channel-123',
        ];
        $this->postJson('/api/v1/organisation-channels/redeem', $payload)->assertOk()->assertContent('false');
        $this->assertDatabaseMissing('organisation_channels', ['external_id' => 'channel-123']);
        $this->postJson('/api/v1/organisation-channels/redeem', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'platform', 'external_id']);
        $this->postJson('/api/v1/organisation-channels/redeem', array_merge($payload, ['code' => 'UNKNOWN']))
            ->assertOk()->assertContent('false');
    }

    public function test_redeem_rejects_duplicate_external_ids_without_consuming_the_code(): void
    {
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create(['platform' => 'discord', 'external_id' => 'shared']);
        $association = app(AssociationService::class)->createAssociation(
            [], Organisation::factory()->create(), User::factory()->create()
        );
        $payload = ['code' => $association['code'], 'platform' => 'telegram', 'external_id' => 'shared'];

        $this->postJson('/api/v1/organisation-channels/redeem', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->assertNull(DB::table('association_codes')->where('id', $association['association_id'])->value('used_at'));
        $this->assertDatabaseCount('organisation_channels', 1);
        $payload['external_id'] = 'another-channel';
        $this->postJson('/api/v1/organisation-channels/redeem', $payload)->assertOk()
            ->assertJsonPath('external_id', 'another-channel');
    }

    public function test_unlink_removes_only_the_requested_channel_and_preserves_events_and_used_codes(): void
    {
        $organisation = Organisation::factory()->create();
        $association = app(AssociationService::class)->createAssociation([], $organisation, User::factory()->create());
        $payload = ['code' => $association['code'], 'platform' => 'discord', 'external_id' => 'channel-123'];
        $this->postJson('/api/v1/organisation-channels/redeem', $payload)->assertOk();
        $organisation->channels()->where('external_id', 'channel-123')->update(['is_active' => false]);
        $other = $organisation->channels()->create(['platform' => 'telegram', 'external_id' => 'other-channel']);
        $event = Event::factory()->create(['organisation_id' => $organisation->id]);

        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => 'channel-123'])->assertNoContent();
        $this->assertDatabaseMissing('organisation_channels', ['external_id' => 'channel-123']);
        $this->assertDatabaseHas('organisation_channels', ['id' => $other->id]);
        $this->assertDatabaseHas('organisations', ['id' => $organisation->id]);
        $this->assertDatabaseHas('events', ['id' => $event->id]);
        $this->assertNotNull(DB::table('association_codes')->where('id', $association['association_id'])->value('used_at'));
        $this->postJson('/api/v1/organisation-channels/redeem', $payload)->assertOk()->assertContent('false');
        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => 'channel-123'])->assertNotFound();
        $this->postJson('/api/v1/events', [
            'description' => 'New event', 'event_start' => '2027-01-01 12:00:00',
            'event_end' => '2027-01-01 13:00:00', 'source' => 'discord', 'external_id' => 'channel-123',
        ])->assertUnprocessable()->assertJsonValidationErrors('external_id');
    }

    public function test_unlink_validates_and_matches_external_ids_exactly(): void
    {
        $channel = Organisation::factory()->create()->channels()->create([
            'platform' => 'discord', 'external_id' => 'CaseSensitive',
        ]);
        $this->postJson('/api/v1/organisation-channels/unlink', [])->assertUnprocessable()
            ->assertJsonValidationErrors('external_id');
        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => str_repeat('a', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors('external_id');
        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => 'casesensitive'])->assertNotFound();
        $this->assertDatabaseHas('organisation_channels', ['id' => $channel->id]);
    }

    public function test_non_admin_cannot_unlink_a_channel(): void
    {
        $channel = Organisation::factory()->create()->channels()->create([
            'platform' => 'discord', 'external_id' => 'channel-123',
        ]);
        Passport::actingAs(User::factory()->create(['role' => 'User']));

        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => 'channel-123'])->assertForbidden();
        $this->assertDatabaseHas('organisation_channels', ['id' => $channel->id]);
    }

    public function test_unlink_rejects_ambiguous_legacy_external_ids(): void
    {
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_25_000000_make_channel_external_id_unique.php');
        $migration->down();
        $organisation = Organisation::factory()->create();
        $organisation->channels()->create(['platform' => 'discord', 'external_id' => 'shared']);
        $organisation->channels()->create(['platform' => 'telegram', 'external_id' => 'shared']);

        $this->postJson('/api/v1/organisation-channels/unlink', ['external_id' => 'shared'])->assertStatus(409);
        $this->assertDatabaseCount('organisation_channels', 2);
    }
}
