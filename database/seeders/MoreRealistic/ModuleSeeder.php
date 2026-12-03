<?php

namespace Database\Seeders\MoreRealistic;

use App\Enums\FrameSupportType as Support;
use App\Models\AttachmentInterface;
use App\Models\BodyZone;
use App\Models\Module;
use App\Models\ModuleType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $types = ModuleType::pluck('id', 'name');
        $interfaces = AttachmentInterface::pluck('id', 'name');
        $zones = BodyZone::pluck('id', 'name');
        $rail = 'Монтажная рейка М6';
        $loop = 'Текстильная петля 40 мм';

        foreach ([
            ['Рама «Смена»', Support::Passive, 51100, 6400, 12000, null, 'exo1.png', 'Грузовой экзоскелет с заводскими опорами рук, ног и поясницы.', [['Поясница', 'Быстросъёмный замок']]],
            ['Рама «Шаг»', Support::Active, 107900, 6120, 12000, 180, 'exo2.png', 'Экзоскелет со встроенными коленными приводами и манжетами.', [['Правая нога', 'Разъём датчика']]],
            ['Рама «Контур»', Support::Hybrid, 68200, 5300, 9600, null, 'exo3.png', 'Пружинная поддержка спины и управляемая поддержка плеча для точных работ.', [['Правое плечо', 'Шарнирная опора']]],
            ['Рама «Вектор»', Support::Active, 142500, 7800, 14500, 260, 'exo4.png', 'Активная основа для сменных комплектов.', [['Таз', 'Разъём питания и данных 24 В']]],
            ['Рама «Ритм»', Support::Passive, 44900, 3700, 8000, null, null, 'Лёгкая основа для повторяющихся операций.', [['Левая рука', $loop]]],
            ['Рама «Мастер»', Support::Passive, 59800, 4900, 10600, null, null, 'Основа для сборки и обслуживания оборудования.', [['Грудь', 'Лента-липучка']]],
            ['Рама «Платформа»', Support::Passive, 79500, 7200, 13800, null, null, 'Усиленный каркас с дополнительной монтажной площадкой.', [['Спина', 'Паз Т-образный']]],
            ['Рама «Баланс»', Support::Passive, 61500, 4400, 9400, null, null, 'Пассивная основа с регулировкой поясничной поддержки.', [['Поясница', 'Быстросъёмный замок']]],
            ['Рама «Трасса»', Support::Active, 117900, 6500, 12800, 220, null, 'Основа для длительных обходов и работы на выезде.', [['Таз', 'Разъём питания 12 В'], ['Левая рука', $loop]]],
            ['Рама «Линия»', Support::Passive, 52700, 4100, 8800, null, null, 'Компактный каркас для узких рабочих проходов.', [['Грудь', 'Стропа 25 мм']]],
        ] as [$name, $supportType, $price, $weight, $limit, $power, $image, $description, $extraSlots]) {
            $module = Module::updateOrCreate(['name' => $name], [
                'description' => $description, 'price' => $price, 'weight_g' => $weight,
                'module_type_id' => $types[ModuleTypeSeeder::FRAME_TYPE],
                'body_zone_id' => null, 'attachment_interface_id' => null,
                ...($image ? ['image_path' => "modules/examples/$image"] : []),
            ]);
            $frame = $module->frame()->updateOrCreate([], [
                'support_type' => $supportType, 'max_total_weight_g' => $limit, 'max_power_output' => $power,
            ]);
            $standardSlots = [['Спина', $rail, $name === 'Рама «Смена»' ? 2 : 1], ['Правая рука', $loop, 1]];
            foreach ([...$standardSlots, ...$extraSlots] as $slot) {
                [$zone, $interface] = $slot;
                $frame->slots()->updateOrCreate(
                    ['body_zone_id' => $zones[$zone], 'attachment_interface_id' => $interfaces[$interface]],
                    ['quantity' => $slot[2] ?? 1],
                );
            }
        }

        foreach ([
            ['Карман для инструмента', 'Навесное оборудование', 'Спина', $rail, 2400, 450, null, 'Съёмный карман на одно крепление.'],
            ['Контейнер', 'Контейнеры', 'Спина', $rail, 4800, 1700, 'container.png', 'Закрытый контейнер для переноски инструмента.'],
            ['Наручный фонарь', 'Освещение', 'Правая рука', $loop, 1900, 180, 'flashlight1.png', 'Фонарь с автономным питанием для правой руки.'],
            ['Компактный фонарь', 'Освещение', 'Левая рука', $loop, 2600, 140, 'flashlight2.png', 'Фонарь для левой руки с рассеянным светом.'],
            ['Поясничная опора', 'Опоры', 'Поясница', 'Быстросъёмный замок', 5200, 610, null, 'Сменная опора с регулировкой положения.'],
            ['Плечевая опора', 'Опоры', 'Правое плечо', 'Шарнирная опора', 7300, 790, null, 'Шарнирная накладка на правое плечо.'],
            ['Нагрудная подкладка', 'Эргономика', 'Грудь', 'Лента-липучка', 2100, 220, null, 'Мягкая подкладка для длительных смен.'],
            ['Защитный кожух', 'Защита', 'Спина', 'Паз Т-образный', 3400, 560, null, 'Съёмная крышка монтажной зоны на спине.'],
            ['Батарея 24 В', 'Питание', 'Таз', 'Разъём питания и данных 24 В', 12800, 940, null, 'Сменный блок питания с индикацией заряда.'],
            ['Батарея 12 В', 'Питание', 'Таз', 'Разъём питания 12 В', 7400, 680, null, 'Компактный блок питания для обходов.'],
            ['Датчик шага', 'Датчики', 'Правая нога', 'Разъём датчика', 4200, 90, null, 'Измеряет частоту и длительность шага.'],
            ['Нагрудная стропа', 'Фиксаторы', 'Грудь', 'Стропа 25 мм', 1100, 120, null, 'Регулируемая стропа с пряжкой.'],
        ] as [$name, $type, $zone, $interface, $price, $weight, $image, $description]) {
            Module::updateOrCreate(['name' => $name], [
                'description' => $description, 'price' => $price, 'weight_g' => $weight,
                'module_type_id' => $types[$type], 'body_zone_id' => $zones[$zone],
                'attachment_interface_id' => $interfaces[$interface],
                ...($image ? ['image_path' => "modules/examples/$image"] : []),
            ]);
        }
    }
}
