<?php

namespace Database\Seeders\MoreRealistic;

use App\Enums\OrderStatus;
use App\Http\Services\OrderService;
use App\Models\Order;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(OrderService $orders): void
    {
        foreach ([
            ['anna@example.test', 'Поддержка в работе', OrderStatus::IN_PROGRESS],
            ['igor@example.test', 'Поддержка в работе', OrderStatus::ON_CONSIDER],
            ['maria@example.test', 'Длительная смена', OrderStatus::COMPLETED],
            ['pavel@example.test', 'Контроль шага', OrderStatus::ON_CONSIDER],
            ['daria@example.test', 'Работа над верстаком', OrderStatus::DENIED],
            ['maxim@example.test', 'Активная конфигурация', OrderStatus::IN_PROGRESS],
            ['olga@example.test', 'Работа при слабом свете', OrderStatus::COMPLETED],
            ['timur@example.test', 'Перенос инструмента', OrderStatus::ON_CONSIDER],
            ['vera@example.test', 'Регулируемая опора', OrderStatus::IN_PROGRESS],
            ['roman@example.test', 'Осмотр на выезде', OrderStatus::DENIED],
        ] as [$email, $name, $status]) {
            $client = User::where('email', $email)->firstOrFail();
            $scheme = Scheme::published()->where('name', $name)->first();
            if ($scheme === null || Order::whereBelongsTo($client)->whereBelongsTo($scheme)->exists()) {
                continue;
            }

            $orders->place($client, $scheme, [[
                'height_cm' => fake()->numberBetween(150, 195),
                'weight_kg' => fake()->numberBetween(50, 100),
            ]], $orders->quote($scheme)['token'])->update(['status' => $status]);
        }
    }
}
