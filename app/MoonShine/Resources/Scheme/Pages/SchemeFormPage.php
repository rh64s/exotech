<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Scheme\Pages;

use App\Models\FrameSlot;
use App\Models\Module;
use App\Models\Scheme;
use App\MoonShine\Resources\Scheme\SchemeFields;
use App\MoonShine\Resources\Scheme\SchemeResource;
use Illuminate\Database\Eloquent\Builder;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Fields\Select;
use Throwable;

/**
 * @extends FormPage<SchemeResource>
 */
class SchemeFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make(SchemeFields::only([
                'id',
                'user_id',
                'frame_id',
                'name',
                'description',
                'official',
                'completed',
            ])),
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

    protected function rules(DataWrapperContract $item): array
    {
        $scheme = $item->getOriginal();

        return [
            'frame_id' => [
                'required',
                'exists:frames,id',
                ...($scheme instanceof Scheme && $scheme->exists ? ['in:'.$scheme->frame_id] : []),
            ],
        ];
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
        $components = parent::bottomLayer();
        $scheme = $this->getItem();

        if (! $scheme instanceof Scheme || ! $scheme->exists || $scheme->completed) {
            return $components;
        }

        $slots = $scheme->frame->slots()->with(['bodyZone', 'attachmentInterface'])->orderBy('id')->get();
        $slotOptions = $slots->mapWithKeys(static fn (FrameSlot $slot): array => [
            $slot->id => "{$slot->bodyZone->name} — {$slot->attachmentInterface->name}",
        ])->all();

        $moduleOptions = $slots->isEmpty() ? [] : Module::query()
            ->where(function (Builder $query) use ($slots): void {
                foreach ($slots as $slot) {
                    $query->orWhereIn('id', $slot->compatibleModules()->select('id'));
                }
            })->orderBy('name')->pluck('name', 'id')->all();

        return [
            ...$components,
            LineBreak::make(),
            Box::make('Установка модуля', [
                FormBuilder::make(route('moonshine.schemes.installations.store', $scheme))
                    ->name('scheme-installation')
                    ->fields([
                        Select::make('Крепление', 'frame_slot_id')
                            ->options($slotOptions)->nullable()->required(),
                        Select::make('Модуль', 'module_id')
                            ->options($moduleOptions)->nullable()->required()->searchable()
                            ->hint('Модуль должен подходить к выбранному креплению.'),
                    ])
                    ->submit('Установить модуль', ['class' => 'btn-primary']),
            ]),
        ];
    }
}
