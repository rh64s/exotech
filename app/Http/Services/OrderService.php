<?php

namespace App\Http\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Scheme;
use App\Models\SchemeModule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const int MAX_QUANTITY = 10;

    public function authorizeScheme(User $user, Scheme $scheme): void
    {
        abort_unless($scheme->user_id === $user->id || $scheme->isPublished(), 404);
    }

    /**
     * @return array{
     *     configuration: array{frame: array{id: int, name: string}, parts: list<array{slot_id: int, zone: string, interface: string, module_id: int, name: string, quantity: int}>},
     *     unitPrice: int,
     *     token: string
     * }
     */
    public function quote(Scheme $scheme): array
    {
        $scheme->load([
            'frame.module',
            'installations' => fn ($query) => $query->orderBy('frame_slot_id')->orderBy('module_id'),
            'installations.module',
            'installations.frameSlot.bodyZone',
            'installations.frameSlot.attachmentInterface',
        ]);

        $frameModule = $scheme->frame->module;
        $configuration = [
            'frame' => ['id' => $scheme->frame_id, 'name' => $frameModule->name],
            'parts' => array_values($scheme->installations
                ->groupBy(fn (SchemeModule $part): string => "{$part->frame_slot_id}:{$part->module_id}")
                ->map(function (Collection $parts): array {
                    $part = $parts->firstOrFail();

                    return [
                        'slot_id' => $part->frame_slot_id,
                        'zone' => $part->frameSlot->bodyZone->name,
                        'interface' => $part->frameSlot->attachmentInterface->name,
                        'module_id' => $part->module_id,
                        'name' => $part->module->name,
                        'quantity' => $parts->count(),
                    ];
                })->all()),
        ];

        $unitPrice = $this->kopecks($frameModule->price) + $scheme->installations
            ->sum(fn (SchemeModule $part): int => $this->kopecks($part->module->price));

        return [
            'configuration' => $configuration,
            'unitPrice' => $unitPrice,
            'token' => hash('sha256', json_encode([$scheme->name, $configuration, $unitPrice], JSON_THROW_ON_ERROR)),
        ];
    }

    /** @param list<array<string, int|string|null>> $items */
    public function place(User $user, Scheme $scheme, array $items, string $token): Order
    {
        return DB::transaction(function () use ($user, $scheme, $items, $token): Order {
            $scheme = Scheme::query()->lockForUpdate()->findOrFail($scheme->id);
            $this->authorizeScheme($user, $scheme);
            if (! $scheme->completed) {
                throw ValidationException::withMessages(['scheme' => 'Перед заказом завершите сборку.']);
            }

            $quote = $this->quote($scheme);
            if (! hash_equals($quote['token'], $token)) {
                throw ValidationException::withMessages(['quote' => 'Состав или стоимость изменились. Проверьте заказ и подтвердите его снова.']);
            }

            $quantity = count($items);
            $total = $quote['unitPrice'] * $quantity;
            if ($quantity < 1 || $quantity > self::MAX_QUANTITY || $total > 9_999_999_999) {
                throw ValidationException::withMessages(['quantity' => 'Укажите допустимое количество экзоскелетов с учётом суммы заказа.']);
            }

            $order = $user->orders()->create([
                'scheme_id' => $scheme->id,
                'quantity' => $quantity,
                'price' => sprintf('%d.%02d', intdiv($total, 100), $total % 100),
                'status' => OrderStatus::ON_CONSIDER,
            ]);
            $order->items()->createMany(array_map(
                fn (array $measurements, int $index): array => [...$measurements, 'position' => $index + 1],
                $items,
                array_keys($items),
            ));

            return $order;
        }, attempts: 3);
    }

    private function kopecks(string $price): int
    {
        return (int) str_replace('.', '', $price);
    }
}
