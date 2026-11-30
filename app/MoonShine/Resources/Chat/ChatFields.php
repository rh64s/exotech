<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Chat;

use App\Models\User;
use App\MoonShine\Fields\FieldSet;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

final class ChatFields extends FieldSet
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'id' => 'ID',
        'name' => 'Название',
        'need_expert_help' => 'Нужна помощь эксперта',
        'is_active' => 'Активен',
        'client_id' => 'Клиент',
        'assigned_to_user_id' => 'Ответственный',
        'created_at' => 'Создан',
    ];

    /**
     * @return array<string, FieldContract>
     */
    public static function make(): array
    {
        return [
            'id' => ID::make(),
            'name' => Text::make(self::LABELS['name'], 'name'),
            'need_expert_help' => Switcher::make(self::LABELS['need_expert_help'], 'need_expert_help'),
            'is_active' => Switcher::make(self::LABELS['is_active'], 'is_active'),
            'client_id' => Select::make(self::LABELS['client_id'], 'client_id')
                ->options(static fn (): array => self::userOptions(['client']))
                ->nullable(),
            'assigned_to_user_id' => Select::make(self::LABELS['assigned_to_user_id'], 'assigned_to_user_id')
                ->options(static fn (): array => self::userOptions(User::SUPPORT_ROLES))
                ->nullable(),
            'created_at' => Date::make(self::LABELS['created_at'], 'created_at'),
        ];
    }

    /**
     * @param  list<string>  $roles
     * @return array<int, string>
     */
    private static function userOptions(array $roles): array
    {
        return User::query()
            ->whereHas('role', fn ($query) => $query->whereIn('name', $roles))
            ->orderBy('surname')
            ->orderBy('name')
            ->get(['id', 'surname', 'name'])
            ->mapWithKeys(static fn (User $user): array => [$user->id => trim("{$user->surname} {$user->name}")])
            ->all();
    }
}
