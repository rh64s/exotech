<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\User\Pages;

use App\Models\User;
use App\MoonShine\Resources\Scheme\SchemeResource;
use App\MoonShine\Resources\User\UserFields;
use App\MoonShine\Resources\User\UserResource;
use Illuminate\Support\Facades\Gate;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Hidden;
use Throwable;

/**
 * @extends DetailPage<UserResource>
 */
class UserDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return UserFields::only([
            'id',
            'surname',
            'name',
            'patronymic',
            'phone',
            'email',
            'role_id',
            'email_verified_at',
            'created_at',
            'updated_at',
            'blocked',
        ]);
    }

    protected function buttons(): ListOf
    {
        $buttons = parent::buttons();
        $user = $this->getItem();

        if ($user instanceof User) {
            $buttons->add(ActionButton::make('Сборки пользователя', app(SchemeResource::class)->getOwnerIndexUrl($user->id)));
        }

        return $buttons;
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
        $user = $this->getItem();

        if ($user instanceof User && Gate::allows('setBlocked', $user)) {
            $components[] = FormBuilder::make(route('moonshine.users.blocked', $user))
                ->fields([Hidden::make(column: 'blocked')->setValue($user->blocked ? '0' : '1')])
                ->submit($user->blocked ? 'Разблокировать пользователя' : 'Заблокировать пользователя');
        }

        return $components;
    }
}
