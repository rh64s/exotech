<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Scheme;

use App\Http\Services\SchemeService;
use App\Models\Scheme;
use App\MoonShine\Resources\Scheme\Pages\SchemeDetailPage;
use App\MoonShine\Resources\Scheme\Pages\SchemeFormPage;
use App\MoonShine\Resources\Scheme\Pages\SchemeIndexPage;
use Illuminate\Support\Facades\DB;
use MoonShine\Contracts\Core\DependencyInjection\FieldsContract;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;

/**
 * @extends ModelResource<Scheme, SchemeIndexPage, SchemeFormPage, SchemeDetailPage>
 */
class SchemeResource extends ModelResource
{
    protected string $model = Scheme::class;

    protected bool $withPolicy = true;

    protected string $title = 'Сборки';

    public function getOwnerIndexUrl(int $userId): string
    {
        return $this->getIndexPageUrl([$this->getQueryParamName('filter').'[user_id]' => $userId]);
    }

    /**
     * @param  DataWrapperContract<Scheme>  $item
     */
    public function delete(DataWrapperContract $item, ?FieldsContract $fields = null): bool
    {
        return app(SchemeService::class)->delete($item->getOriginal());
    }

    /** @param array<int|string> $ids */
    public function massDelete(array $ids): void
    {
        DB::transaction(fn () => parent::massDelete($ids));
    }

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            SchemeIndexPage::class,
            SchemeFormPage::class,
            SchemeDetailPage::class,
        ];
    }
}
