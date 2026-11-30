<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat\Pages;

use App\Models\Role;
use App\Models\User;
use App\MoonShine\Resources\Chat\ChatFields;
use App\MoonShine\Resources\Chat\ChatResource;
use Illuminate\Database\Query\Builder;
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
 * @extends FormPage<ChatResource>
 */
class ChatFormPage extends FormPage
{
    /**
     * @return list<ComponentContract|FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            Box::make(ChatFields::only([
                'id',
                'name',
                'need_expert_help',
                'is_active',
                'client_id',
                'assigned_to_user_id',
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
        return [
            'client_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->withoutTrashed()
                    ->where(fn (Builder $users) => $users->whereIn('role_id', Role::query()
                        ->select('id')->where('name', 'client'))),
            ],
            'assigned_to_user_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->withoutTrashed()
                    ->where(fn (Builder $users) => $users->whereIn('role_id', Role::query()
                        ->select('id')->whereIn('name', User::SUPPORT_ROLES))),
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
        return [
            ...parent::bottomLayer(),
        ];
    }
}
