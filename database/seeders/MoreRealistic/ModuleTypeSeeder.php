<?php

namespace Database\Seeders\MoreRealistic;

use App\Models\ModuleType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ModuleTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    public const string FRAME_TYPE = ModuleType::FRAME_NAME;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            self::FRAME_TYPE => 'Экзоскелет с креплениями для сменных модулей.',
            'Навесное оборудование' => 'Крепится к экзоскелету.',
            'Освещение' => 'Подсветка рабочей зоны и проходов.',
            'Контейнеры' => 'Закрытые ёмкости для инструмента и расходников.',
            'Опоры' => 'Поддержка отдельных зон тела.',
            'Эргономика' => 'Накладки и подкладки для комфорта.',
            'Защита' => 'Защитные элементы для креплений и корпуса.',
            'Питание' => 'Сменные источники электропитания.',
            'Датчики' => 'Измерение движения и нагрузки.',
            'Фиксаторы' => 'Ремни, стропы и зажимы.',
        ] as $name => $description) {
            ModuleType::updateOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
