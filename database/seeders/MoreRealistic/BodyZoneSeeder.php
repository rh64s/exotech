<?php

namespace Database\Seeders\MoreRealistic;

use App\Models\BodyZone;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BodyZoneSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['Каркас', 'Спина', 'Правая рука', 'Левая рука', 'Правая нога', 'Левая нога', 'Поясница', 'Грудь', 'Правое плечо', 'Левое плечо', 'Таз'] as $name) {
            BodyZone::firstOrCreate(['name' => $name]);
        }
    }
}
