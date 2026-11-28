<?php

namespace Database\Seeders\Faker;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ChatSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $clients = User::query()->whereHas('role', fn ($roles) => $roles->where('name', 'client'))->get();
        $staff = User::query()->whereHas('role', fn ($roles) => $roles->whereIn('name', User::SUPPORT_ROLES))->get();
        if ($clients->isEmpty()) {
            return;
        }

        for ($index = 0; $index < 10; $index++) {
            $scenario = $index % 3;
            $client = $clients->random();
            $assignee = $scenario !== 0 && $staff->isNotEmpty() ? $staff->random() : null;
            $subject = fake()->randomElement(['Запасные ремни', 'Крепления для сумки', 'Регулировка каркаса']);
            $chat = $client->chats()->make(['name' => $subject]);
            $chat->assigned_to_user_id = $assignee?->id;
            $chat->save();
            $chat->messages()->create([
                'user_id' => $client->id,
                'content' => "Здравствуйте! Нужна консультация по теме «{$subject}». Можете помочь?",
            ]);
            if ($scenario === 2 && $assignee !== null) {
                $chat->messages()->create([
                    'user_id' => $assignee->id,
                    'content' => 'Здравствуйте! Да, подскажите модель вашего каркаса, и мы подберём подходящий вариант.',
                ]);
            }
        }
    }
}
