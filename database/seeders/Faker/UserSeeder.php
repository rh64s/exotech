<?php

namespace Database\Seeders\Faker;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = Role::query()->whereIn('name', ['client', 'expert'])->orderBy('id')->get();

        if ($roles->isEmpty()) {
            return;
        }

        User::factory()
            ->count(9)
            ->sequence(fn ($sequence): array => [
                'role_id' => $roles[$sequence->index % $roles->count()]->id,
            ])
            ->create();
    }
}
