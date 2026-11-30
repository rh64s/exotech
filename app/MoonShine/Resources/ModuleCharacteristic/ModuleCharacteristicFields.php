<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\ModuleCharacteristic;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\ModuleCharacteristic;
use App\MoonShine\Fields\FieldSet;
use App\MoonShine\Resources\Module\ModuleResource;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Textarea;

final class ModuleCharacteristicFields extends FieldSet
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'id' => 'ID',
        'value' => 'Значение',
        'module_id' => 'Модуль',
        'characteristic_id' => 'Характеристика',
    ];

    /**
     * @return array<string, FieldContract>
     */
    public static function make(): array
    {
        return [
            'id' => ID::make(),
            'value' => Textarea::make(self::LABELS['value'], 'value')
                ->hint('Для логических характеристик: 1 — Да, 0 — Нет.')
                ->required()
                ->changeFill(static function (mixed $item): ?string {
                    if (! $item instanceof ModuleCharacteristic) {
                        return null;
                    }

                    $type = $item->characteristic?->data_type;
                    $value = $type === null ? null : $item->getAttribute($type->valueColumn());

                    return match (true) {
                        $value === null => null,
                        $type === CharacteristicsType::Boolean => (bool) $value ? '1' : '0',
                        default => (string) $value,
                    };
                })
                ->onApply(static function (ModuleCharacteristic $item, mixed $value): ModuleCharacteristic {
                    $type = Characteristic::findOrFail(request()->integer('characteristic_id'))->data_type;

                    return $item->fill([
                        ...array_fill_keys(CharacteristicsType::valueColumns(), null),
                        $type->valueColumn() => match ($type) {
                            CharacteristicsType::String => (string) $value,
                            CharacteristicsType::Integer => (int) $value,
                            CharacteristicsType::Float => (float) $value,
                            CharacteristicsType::Boolean => (bool) $value,
                        },
                    ]);
                }),
            'module_id' => BelongsTo::make(self::LABELS['module_id'], 'module', 'name', resource: ModuleResource::class)
                ->required(),
            'characteristic_id' => Select::make(self::LABELS['characteristic_id'], 'characteristic_id')
                ->options(static fn (): array => Characteristic::query()->pluck('name', 'id')->toArray())
                ->required(),
        ];
    }
}
