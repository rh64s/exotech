<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame;

use App\Models\Module;
use App\MoonShine\Resources\Frame\Pages\FrameBaseFormPage;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Ability;

/**
 * The relation forms need a module ID as their parent, not the frame ID.
 *
 * @extends ModelResource<Module, IndexPage, FrameBaseFormPage, DetailPage>
 */
class FrameBaseResource extends ModelResource
{
    protected string $model = Module::class;

    protected function modifyItemQueryBuilder(Builder $builder): Builder
    {
        return $builder->has('frame');
    }

    protected function isCan(Ability $ability): bool
    {
        return $ability === Ability::UPDATE
            && request()->routeIs('moonshine.has-many.form', 'moonshine.has-many.list')
            && parent::isCan($ability);
    }

    /** @return list<class-string<PageContract>> */
    protected function pages(): array
    {
        return [FrameBaseFormPage::class];
    }
}
