<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use App\Services\UserService;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_defaults_to_user_and_persists_manual_role_changes(): void
    {
        $service = app(UserService::class);
        $user = $service->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->assertSame('User', $user->toArray()['role']);
        $this->assertSame('User', $user->fresh()->role);

        $service->update($user->id, ['role' => 'Admin']);

        $this->assertSame('Admin', $service->show($user->id)->role);
    }

    public function test_seeders_create_user_roles_and_memberships_without_pivot_roles(): void
    {
        $this->seed([UserSeeder::class, OrganisationSeeder::class]);

        $this->assertDatabaseCount('users', 10);
        $this->assertSame(10, User::where('role', 'User')->count());
        $this->assertFalse(Schema::hasColumn('organisation_user', 'role'));
        $this->assertNotEmpty(Organisation::firstOrFail()->users);
        $this->assertNotEmpty(User::has('organisations')->firstOrFail()->organisations);
    }

    public function test_role_migration_resets_existing_roles_and_rolls_back_memberships(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $user = User::factory()->create();
        $unaffiliated = User::factory()->create(['role' => 'Admin']);
        $organisation = Organisation::factory()->create();
        $organisation->users()->attach([$admin->id, $user->id]);
        $migration = require database_path('migrations/2026_12_17_003200_move_role_from_organisation_user_to_users.php');

        $migration->down();

        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertDatabaseHas('organisation_user', [
            'organisation_id' => $organisation->id,
            'user_id' => $admin->id,
            'role' => 'Admin',
        ]);
        DB::table('organisation_user')->where('user_id', $user->id)->update(['role' => 'member']);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('organisation_user', 'role'));
        $this->assertDatabaseCount('organisation_user', 2);
        foreach ([$admin, $user, $unaffiliated] as $existingUser) {
            $this->assertSame('User', $existingUser->fresh()->role);
        }

        $newUser = User::factory()->raw();
        unset($newUser['role']);
        $id = DB::table('users')->insertGetId($newUser);

        $this->assertSame('User', User::findOrFail($id)->role);
    }
}
