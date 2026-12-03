<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Scheme;

use App\Models\Scheme;
use App\MoonShine\Resources\Scheme\Pages\SchemeDetailPage;
use App\MoonShine\Resources\Scheme\Pages\SchemeFormPage;
use App\MoonShine\Resources\Scheme\Pages\SchemeIndexPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

    protected string $title = 'Сборки';

    /**
     * @param  DataWrapperContract<Scheme>  $item
     * @return DataWrapperContract<Scheme>
     */
    public function save(DataWrapperContract $item, ?FieldsContract $fields = null): DataWrapperContract
    {
        $scheme = $item->getOriginal();
        if (! $scheme->exists) {
            return parent::save($item, $fields);
        }

        return DB::transaction(function () use ($scheme, $item, $fields): DataWrapperContract {
            $current = Scheme::query()->lockForUpdate()->findOrFail($scheme->id);
            $saved = parent::save($item, $fields);

            if ($current->hasActiveOrders()) {
                $updated = Scheme::query()->findOrFail($current->id);
                if (! $updated->completed || $updated->only(['frame_id', 'user_id', 'official']) !== $current->only(['frame_id', 'user_id', 'official'])) {
                    throw ValidationException::withMessages([
                        'completed' => 'Нельзя снять завершение или переназначить сборку, пока у неё есть активные заказы.',
                    ]);
                }
            }

            return $saved;
        });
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
