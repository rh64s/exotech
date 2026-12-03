<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame\Pages;

use App\MoonShine\Resources\Frame\FrameBaseResource;
use App\MoonShine\Resources\ModuleCharacteristic\ModuleCharacteristicResource;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\FormPage;

/** @extends FormPage<FrameBaseResource> */
class FrameBaseFormPage extends FormPage
{
    public static function characteristicRelation(): HasMany
    {
        return HasMany::make('Характеристики', 'characteristicValues', resource: ModuleCharacteristicResource::class)
            ->creatable();
    }

    protected function fields(): iterable
    {
        return [self::characteristicRelation()];
    }

    protected function topLayer(): array
    {
        return [];
    }

    protected function mainLayer(): array
    {
        return [];
    }
}
