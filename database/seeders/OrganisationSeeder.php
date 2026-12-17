<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        $organisations = Organisation::factory()->count(10)->create();

        foreach ($organisations as $organisation) {
            $user = $users->random();
            $organisation->users()->attach($user->id);

            // Assign up to three additional members.
            $members = $users
                ->where('id', '!=', $user->id)
                ->random(rand(1, 3));

            foreach ($members as $member) {
                $organisation->users()->attach($member->id);
            }
        }
    }
}
