<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame;

use App\Enums\FrameSupportType;
use App\Models\Frame;
use App\MoonShine\Fields\FieldSet;
use App\MoonShine\Resources\Module\ModuleFields;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Number;

final class FrameFields extends FieldSet
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'id' => 'ID',
        'max_total_weight_g' => 'Максимальная масса сборки, г',
        'max_power_output' => 'Максимальная выходная мощность, Вт',
    ];

    /**
     * @return array<string, FieldContract>
     */
    public static function make(): array
    {
        $fields = [
            'id' => ID::make(),
            'support_type' => Enum::make('Тип поддержки', 'support_type')->attach(FrameSupportType::class)->nullable()->required(),
            'max_total_weight_g' => Number::make(self::LABELS['max_total_weight_g'], 'max_total_weight_g')->min(1)->required(),
            'max_power_output' => Number::make(self::LABELS['max_power_output'], 'max_power_output')->nullable(),
        ];

        foreach (ModuleFields::only(['name', 'description', 'image_path', 'price', 'weight_g']) as $field) {
            $column = $field->getColumn();
            $fields[$column] = $field->changeFill(static fn (mixed $item): mixed => $item instanceof Frame
                ? $item->module?->getAttribute($column)
                : null);
        }

        return $fields;
    }
}
