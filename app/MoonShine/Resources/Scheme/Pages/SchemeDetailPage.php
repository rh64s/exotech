<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Scheme\Pages;

use App\Models\Scheme;
use App\Models\SchemeModule;
use App\MoonShine\Resources\Scheme\SchemeFields;
use App\MoonShine\Resources\Scheme\SchemeResource;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Text;
use Throwable;

/**
 * @extends DetailPage<SchemeResource>
 */
class SchemeDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return SchemeFields::only([
            'id',
            'user_id',
            'frame_id',
            'name',
            'description',
            'official',
            'completed',
            'created_at',
            'updated_at',
        ]);
    }

    protected function buttons(): ListOf
    {
        return parent::buttons();
    }

    /**
     * @param  TableBuilder  $component
     * @return TableBuilder
     */
    protected function modifyDetailComponent(ComponentContract $component): ComponentContract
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
        $components = parent::mainLayer();
        $scheme = $this->getItem();

        if (! $scheme instanceof Scheme) {
            return $components;
        }

        $scheme->loadMissing(['installations.module', 'installations.frameSlot.bodyZone', 'installations.frameSlot.attachmentInterface']);
        $installations = $scheme->installations->map(static fn (SchemeModule $installation): array => [
            'module' => $installation->module->name,
            'zone' => $installation->frameSlot->bodyZone->name,
            'interface' => $installation->frameSlot->attachmentInterface->name,
        ]);

        return [
            ...$components,
            Box::make('Установленные модули', [
                TableBuilder::make([
                    Text::make('Модуль', 'module'),
                    Text::make('Зона', 'zone'),
                    Text::make('Интерфейс крепления', 'interface'),
                ], $installations->all()),
            ]),
        ];
    }

    /**
     * @return list<ComponentContract>
     *
     * @throws Throwable
     */
    protected function bottomLayer(): array
    {
        return [
            ...parent::bottomLayer(),
        ];
    }
}
