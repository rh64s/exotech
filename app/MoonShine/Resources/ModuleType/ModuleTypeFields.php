<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\ModuleType;

use App\MoonShine\Fields\FieldSet;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

final class ModuleTypeFields extends FieldSet
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'id' => 'ID',
        'name' => 'Название',
        'description' => 'Описание',
        'modules' => 'Модули',
    ];

    /**
     * @return array<string, FieldContract>
     */
    public static function make(): array
    {
        return [
            'id' => ID::make(),
            'name' => Text::make(self::LABELS['name'], 'name')->required(),
            'description' => Textarea::make(self::LABELS['description'], 'description'),
            'modules' => HasMany::make(self::LABELS['modules'], 'modules'),
        ];
    }
}
