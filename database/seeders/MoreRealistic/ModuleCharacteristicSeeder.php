<?php

namespace Database\Seeders\MoreRealistic;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\Module;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ModuleCharacteristicSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $characteristics = Characteristic::all()->keyBy('name');
        $emptyValues = array_fill_keys(CharacteristicsType::valueColumns(), null);
        foreach ([
            'Рама «Смена»' => ['Материал основы' => 'Алюминиевый сплав', 'Усилие компенсации' => 130],
            'Рама «Шаг»' => ['Материал основы' => 'Алюминиевый сплав', 'Номинальная мощность' => 180],
            'Рама «Контур»' => ['Материал основы' => 'Композит'],
            'Рама «Вектор»' => ['Материал основы' => 'Алюминиевый сплав', 'Номинальная мощность' => 260],
            'Рама «Ритм»' => ['Материал основы' => 'Композит'],
            'Рама «Мастер»' => ['Материал основы' => 'Алюминиевый сплав'],
            'Рама «Платформа»' => ['Материал основы' => 'Сталь'],
            'Рама «Баланс»' => ['Материал основы' => 'Композит'],
            'Рама «Трасса»' => ['Материал основы' => 'Алюминиевый сплав', 'Номинальная мощность' => 220],
            'Рама «Линия»' => ['Материал основы' => 'Алюминиевый сплав'],
            'Карман для инструмента' => ['Съёмная подкладка' => false],
            'Контейнер' => ['Объём' => 4.5, 'Быстросъёмный' => false],
            'Наручный фонарь' => ['Световой поток' => 240],
            'Компактный фонарь' => ['Световой поток' => 180],
            'Поясничная опора' => ['Угол регулировки' => 30, 'Быстросъёмный' => true],
            'Плечевая опора' => ['Угол регулировки' => 45],
            'Нагрудная подкладка' => ['Съёмная подкладка' => true],
            'Защитный кожух' => ['Быстросъёмный' => false],
            'Батарея 24 В' => ['Ёмкость' => 4.8],
            'Батарея 12 В' => ['Ёмкость' => 3.2],
            'Датчик шага' => ['Частота измерений' => 50],
            'Нагрудная стропа' => ['Быстросъёмный' => true],
        ] as $moduleName => $values) {
            $module = Module::where('name', $moduleName)->firstOrFail();
            $assignments = [];
            foreach ($values as $name => $value) {
                $characteristic = $characteristics[$name];
                $assignments[$characteristic->id] = [...$emptyValues, $characteristic->data_type->valueColumn() => $value];
            }
            $module->characteristics()->syncWithoutDetaching($assignments);
        }
    }
}
