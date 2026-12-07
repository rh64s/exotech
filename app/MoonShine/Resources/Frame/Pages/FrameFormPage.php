<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame\Pages;

use App\Models\Frame;
use App\MoonShine\Fields\CharacteristicEditor;
use App\MoonShine\Resources\Frame\FrameFields;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Layout\Box;

class FrameFormPage extends FormPage
{
    protected function fields(): iterable
    {
        $frame = $this->getItem();

        return [
            Box::make('Экзоскелет', FrameFields::only([
                'name',
                'description',
                'image_path',
                'price',
                'weight_g',
                'support_type',
                'max_total_weight_g',
                'max_power_output',
            ])),
            CharacteristicEditor::make($frame instanceof Frame ? $frame->module : null, $this->getResource()->getUriKey()),
            HasMany::make('Крепления', 'slots', resource: FrameSlotResource::class)->creatable(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    protected function formButtons(): ListOf
    {
        return parent::formButtons();
    }

    protected function getFormAction(): string
    {
        return $this->isItemExists()
            ? route('moonshine.inventory.frames.update', $this->getItem())
            : route('moonshine.inventory.frames.store');
    }

    protected function modifyFormComponent(FormBuilderContract $component): FormBuilderContract
    {
        return $component;
    }

    protected function topLayer(): array
    {
        return [
            ...parent::topLayer(),
        ];
    }

    protected function mainLayer(): array
    {
        return [
            ...parent::mainLayer(),
        ];
    }
}
