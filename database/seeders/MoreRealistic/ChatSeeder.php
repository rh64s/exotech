<?php

namespace Database\Seeders\MoreRealistic;

use App\Models\Chat;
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
        $anna = User::where('email', 'anna@example.test')->firstOrFail();
        $igor = User::where('email', 'igor@example.test')->firstOrFail();
        $expert = User::where('email', 'elena@example.test')->firstOrFail();
        $admin = User::whereHas('role', fn ($roles) => $roles->where('name', 'admin'))->oldest('id')->firstOrFail();

        foreach ([
            ['Карманы для мастерской', $anna, $expert, 'Можно закрепить два одинаковых кармана для инструмента?', 'Да, на спине у «Смены» два места. Посмотрите сборку «Поддержка в работе».'],
            ['Крепление фонаря', $igor, $admin, 'Куда крепится наручный фонарь?', 'Выберите текстильную петлю на правой руке.'],
            ['Подбор размера', $anna, null, 'Подскажите, как измерить длину спины для каркаса?', null],
            ['Запасные ремни', $igor, $expert, 'Можно заказать запасной ремень для «Смены»?', null],
        ] as [$subject, $client, $assignee, $question, $answer]) {
            $chat = Chat::firstOrNew(['name' => $subject]);
            $chat->client_id = $client->id;
            $chat->assigned_to_user_id = $assignee?->id;
            $chat->save();
            $chat->messages()->firstOrCreate(['user_id' => $client->id, 'content' => $question]);
            if ($answer !== null && $assignee !== null) {
                $chat->messages()->firstOrCreate(['user_id' => $assignee->id, 'content' => $answer]);
            }
        }
    }
}
