<?php

namespace Database\Seeders\MoreRealistic;

use App\Enums\AttachmentInterfaceType;
use App\Models\AttachmentInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AttachmentInterfaceSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            'Монтажная рейка М6' => AttachmentInterfaceType::Mechanical,
            'Быстросъёмный замок' => AttachmentInterfaceType::Mechanical,
            'Шарнирная опора' => AttachmentInterfaceType::Mechanical,
            'Паз Т-образный' => AttachmentInterfaceType::Mechanical,
            'Разъём питания и данных 24 В' => AttachmentInterfaceType::Electrical,
            'Разъём питания 12 В' => AttachmentInterfaceType::Electrical,
            'Разъём датчика' => AttachmentInterfaceType::Electrical,
            'Текстильная петля 40 мм' => AttachmentInterfaceType::Other,
            'Стропа 25 мм' => AttachmentInterfaceType::Other,
            'Лента-липучка' => AttachmentInterfaceType::Other,
        ] as $name => $type) {
            AttachmentInterface::updateOrCreate(['name' => $name], ['type' => $type]);
        }
    }
}
