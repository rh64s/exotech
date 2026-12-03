<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Frame;

use App\Http\Services\InventoryService;
use App\Models\Frame;
use App\MoonShine\Resources\Frame\Pages\FrameDetailPage;
use App\MoonShine\Resources\Frame\Pages\FrameFormPage;
use App\MoonShine\Resources\Frame\Pages\FrameIndexPage;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Crud\Attributes\DestroyHandler;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Ability;

/**
 * @extends ModelResource<Frame, FrameIndexPage, FrameFormPage, FrameDetailPage>
 */
#[DestroyHandler(InventoryService::class, 'deleteFrame')]
class FrameResource extends ModelResource
{
    protected string $model = Frame::class;

    protected string $title = 'Экзоскелеты';

    protected bool $isAsync = false;

    protected array $with = ['module'];

    protected function modifyItemQueryBuilder(Builder $builder): Builder
    {
        return $builder->with('module');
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
            FrameIndexPage::class,
            FrameFormPage::class,
            FrameDetailPage::class,
        ];
    }
}
