<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Module;

use App\Http\Services\InventoryService;
use App\Models\Module;
use App\MoonShine\Resources\Module\Pages\ModuleDetailPage;
use App\MoonShine\Resources\Module\Pages\ModuleFormPage;
use App\MoonShine\Resources\Module\Pages\ModuleIndexPage;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Crud\Attributes\DestroyHandler;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Ability;

/**
 * @extends ModelResource<Module, ModuleIndexPage, ModuleFormPage, ModuleDetailPage>
 */
#[DestroyHandler(InventoryService::class, 'deleteModule')]
class ModuleResource extends ModelResource
{
    protected string $model = Module::class;

    protected string $title = 'Модули';

    protected bool $isAsync = false;

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->whereDoesntHave('frame');
    }

    protected function modifyItemQueryBuilder(Builder $builder): Builder
    {
        return $builder->whereDoesntHave('frame');
    }

    protected function isCan(Ability $ability): bool
    {
        return ! request()->routeIs('moonshine.crud.store', 'moonshine.crud.update')
            && parent::isCan($ability);
    }

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            ModuleIndexPage::class,
            ModuleFormPage::class,
            ModuleDetailPage::class,
        ];
    }
}
