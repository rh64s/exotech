<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame\Pages;

use App\Models\Frame;
use App\MoonShine\Resources\Frame\FrameBaseResource;
use App\MoonShine\Resources\Frame\FrameFields;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Fields\Relationships\HasMany;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Box;
use Throwable;

/**
 * @extends FormPage<FrameResource>
 */
class FrameFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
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

    /**
     * @param  FormBuilder  $component
     * @return FormBuilder
     */
    protected function modifyFormComponent(FormBuilderContract $component): FormBuilderContract
    {
        return $component;
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function topLayer(): array
    {
        return [
            ...parent::topLayer(),
        ];
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function mainLayer(): array
    {
        return [
            ...parent::mainLayer(),
        ];
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function bottomLayer(): array
    {
        $frame = $this->getItem();
        if (! $frame instanceof Frame || ! $frame->exists) {
            return [];
        }

        $frameBaseResource = app(FrameBaseResource::class);
        $characteristics = FrameBaseFormPage::characteristicRelation()
            ->nowOn($frameBaseResource->getFormPage(), $frameBaseResource, ['resourceItem' => $frame->module_id])
            ->fillCast($frame->module, $frameBaseResource->getCaster());

        return [...parent::bottomLayer(), Box::make([$characteristics])];
    }
}
