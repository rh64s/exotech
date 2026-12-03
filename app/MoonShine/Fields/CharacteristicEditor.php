<?php

declare(strict_types=1);

namespace App\MoonShine\Fields;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\Module;
use Illuminate\Support\ViewErrorBag;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\Layout\Box;

final class CharacteristicEditor
{
    public static function make(?Module $module, string $errorBag): Box
    {
        return Box::make('Характеристики', [
            FlexibleRender::make(view('moonshine.characteristic-editor'), static function () use ($module, $errorBag): array {
                $characteristics = Characteristic::query()->orderBy('name')->orderBy('id')->get();
                $errors = session('errors');
                $messages = $errors instanceof ViewErrorBag ? $errors->getBag($errorBag)->getMessages() : [];

                return [
                    'characteristics' => $characteristics,
                    'types' => (object) $characteristics->mapWithKeys(
                        static fn (Characteristic $characteristic): array => [$characteristic->id => $characteristic->data_type->value],
                    )->all(),
                    'rows' => self::rows($module),
                    'messages' => collect($messages)
                        ->filter(static fn (array $messages, string $key): bool => $key === 'characteristics' || str_starts_with($key, 'characteristics.'))
                        ->flatten(),
                ];
            }),
        ]);
    }

    /** @return list<array{characteristic_id: string, value: string}> */
    private static function rows(?Module $module): array
    {
        if (session()->hasOldInput('characteristics_submitted') || session()->hasOldInput('characteristics')) {
            return array_values(collect((array) old('characteristics', []))
                ->filter(static fn (mixed $row): bool => is_array($row))
                ->map(static fn (array $row): array => [
                    'characteristic_id' => is_scalar($row['characteristic_id'] ?? null) ? (string) $row['characteristic_id'] : '',
                    'value' => is_scalar($row['value'] ?? null) ? (string) (is_bool($row['value']) ? (int) $row['value'] : $row['value']) : '',
                ])->all());
        }

        return array_values($module?->characteristics()->orderBy('characteristics.name')->orderBy('characteristics.id')->get()
            ->map(static function (Characteristic $characteristic): array {
                $type = $characteristic->data_type;
                $value = $characteristic->pivot->getAttribute($type->valueColumn());

                return [
                    'characteristic_id' => (string) $characteristic->id,
                    'value' => $type === CharacteristicsType::Boolean && $value !== null ? (string) (int) $value : (string) $value,
                ];
            })->all() ?? []);
    }
}
