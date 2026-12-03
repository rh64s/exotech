<?php

namespace Database\Seeders\MoreRealistic;

use App\Models\Module;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SchemeSeeder extends Seeder
{
    use WithoutModelEvents;

    /** @var array<string, array{string, string, array<string, int>}> */
    public const array TEMPLATES = [
        'Поддержка в работе' => ['Рама «Смена»', 'Грузовой каркас с двумя карманами для инструмента.', ['Карман для инструмента' => 2]],
        'Работа при слабом свете' => ['Рама «Ритм»', 'Фонари на обеих руках для подсветки рабочей зоны.', ['Наручный фонарь' => 1, 'Компактный фонарь' => 1]],
        'Длительная смена' => ['Рама «Мастер»', 'Мягкая подкладка и лёгкий инструментальный карман.', ['Нагрудная подкладка' => 1, 'Карман для инструмента' => 1]],
        'Перенос инструмента' => ['Рама «Платформа»', 'Усиленный каркас с закрытым контейнером и кожухом.', ['Контейнер' => 1, 'Защитный кожух' => 1]],
        'Регулируемая опора' => ['Рама «Баланс»', 'Сменная поясничная опора для задач в наклоне.', ['Поясничная опора' => 1]],
        'Осмотр на выезде' => ['Рама «Трасса»', 'Лёгкий фонарь и отдельная батарея.', ['Компактный фонарь' => 1, 'Батарея 12 В' => 1]],
        'Работа в проходах' => ['Рама «Линия»', 'Компактная основа с фиксирующей стропой.', ['Нагрудная стропа' => 1, 'Наручный фонарь' => 1]],
        'Контроль шага' => ['Рама «Шаг»', 'Комплект для наблюдения за частотой движения.', ['Датчик шага' => 1, 'Наручный фонарь' => 1]],
        'Работа над верстаком' => ['Рама «Контур»', 'Плечевая поддержка и инструмент под рукой.', ['Плечевая опора' => 1, 'Карман для инструмента' => 1]],
        'Активная конфигурация' => ['Рама «Вектор»', 'Активная основа со сменной батареей и контейнером.', ['Батарея 24 В' => 1, 'Контейнер' => 1]],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $frames = Module::whereHas('frame')->with('frame')->get()->keyBy('name');

        foreach (self::TEMPLATES as $name => [$frame, $description]) {
            Scheme::updateOrCreate(
                ['name' => $name, 'user_id' => null, 'official' => true],
                ['frame_id' => $frames[$frame]->frame->id, 'description' => $description, 'completed' => true],
            );
        }

        foreach ([
            ['Мой грузовой каркас', 'Рама «Смена»', 'igor@example.test'],
            ['Сборка для мастерской', 'Рама «Мастер»', 'maria@example.test'],
            ['Черновик для обходов', 'Рама «Трасса»', 'roman@example.test'],
        ] as [$name, $frame, $email]) {
            $user = User::where('email', $email)->firstOrFail();
            if ($user->schemes()->count() < (int) config('app.schemes.max_per_user')) {
                $user->schemes()->firstOrCreate(
                    ['name' => $name],
                    ['frame_id' => $frames[$frame]->frame->id, 'description' => 'Черновик без аксессуаров.'],
                );
            }
        }
    }
}
