<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Scheme;
use App\MoonShine\Resources\Order\Pages\OrderDetailPage;
use App\MoonShine\Resources\Order\Pages\OrderFormPage;
use App\MoonShine\Resources\Order\Pages\OrderIndexPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MoonShine\Contracts\Core\DependencyInjection\FieldsContract;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/**
 * @extends ModelResource<Order, OrderIndexPage, OrderFormPage, OrderDetailPage>
 */
class OrderResource extends ModelResource
{
    protected string $model = Order::class;

    protected string $title = 'Заказы';

    /** @return ListOf<Action> */
    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW, Action::UPDATE]);
    }

    /**
     * @param  DataWrapperContract<Order>  $item
     * @return DataWrapperContract<Order>
     */
    public function save(DataWrapperContract $item, ?FieldsContract $fields = null): DataWrapperContract
    {
        $order = $item->getOriginal();
        if ($order->scheme_id === null) {
            return parent::save($item, $fields);
        }

        return DB::transaction(function () use ($order, $item, $fields): DataWrapperContract {
            $scheme = Scheme::query()->lockForUpdate()->findOrFail($order->scheme_id);
            $saved = parent::save($item, $fields);
            if (! $scheme->completed && in_array($order->status, OrderStatus::active(), true)) {
                throw ValidationException::withMessages(['status' => 'Нельзя возобновить заказ, пока сборка находится в черновике.']);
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
            OrderIndexPage::class,
            OrderFormPage::class,
            OrderDetailPage::class,
        ];
    }
}
