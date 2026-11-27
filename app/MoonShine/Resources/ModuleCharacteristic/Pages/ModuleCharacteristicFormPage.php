<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\ModuleCharacteristic\Pages;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\MoonShine\Resources\ModuleCharacteristic\ModuleCharacteristicFields;
use App\MoonShine\Resources\ModuleCharacteristic\ModuleCharacteristicResource;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Contracts\UI\FormBuilderContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Box;
use Throwable;

/**
 * @extends FormPage<ModuleCharacteristicResource>
 */
class ModuleCharacteristicFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make(ModuleCharacteristicFields::only([
                'id',
                'value',
                'module_id',
                'characteristic_id',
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
        $characteristicId = filter_var(request('characteristic_id'), FILTER_VALIDATE_INT);
        $type = $characteristicId === false ? null : Characteristic::find($characteristicId)?->data_type;

        return [
            'module_id' => ['required', 'integer', 'exists:modules,id'],
            'characteristic_id' => [
                'bail', 'required', 'integer', 'exists:characteristics,id',
                Rule::unique('module_characteristics')
                    ->where('module_id', request()->integer('module_id'))
                    ->ignore($item->getOriginal()?->id),
            ],
            'value' => ['required', ...match ($type) {
                CharacteristicsType::Integer => ['integer', 'between:-2147483648,2147483647'],
                CharacteristicsType::Float => ['numeric', 'between:-1.7976931348623157e308,1.7976931348623157e308'],
                CharacteristicsType::Boolean => ['boolean'],
                default => ['string'],
            }],
        ];
    }

    public function validationMessages(): array
    {
        return [
            'characteristic_id.unique' => 'У этого модуля уже есть значение для выбранной характеристики.',
            'value.boolean' => 'Введите 1 для «Да» или 0 для «Нет».',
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
        return [
            ...parent::bottomLayer(),
        ];
    }
}
