<?php

namespace Database\Seeders\MoreRealistic;

use App\Models\User;
use Illuminate\Database\Seeder;
use MoonShine\Laravel\Notifications\DatabaseNotification;
use Ramsey\Uuid\Uuid;

class AdminNotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'email@notexists.com')->firstOrFail();
        foreach ([
            'Подготовлена сборка «Поддержка в работе».',
            'В каталоге опубликована сборка «Контроль шага».',
            'Добавлен каркас «Контур».',
            'Обновлены характеристики контейнера для инструмента.',
            'Проверены крепления для конфигурации «Работа при слабом свете».',
            'В каталог добавлена батарея 12 В.',
            'Сборка «Регулируемая опора» доступна в каталоге.',
            'Готов комплект для выездных обходов.',
            'Обновлено описание каркаса «Мастер».',
            'Подготовлен образец комплектации для узких проходов.',
        ] as $message) {
            $admin->notifications()->firstOrCreate(
                ['id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'exotech/demo/notification/'.$message)->toString()],
                ['type' => DatabaseNotification::class, 'data' => (new DatabaseNotification($message))->toArray($admin)],
            );
        }
    }
}
