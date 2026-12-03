<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Order\Pages;

use App\Models\Order;
use App\MoonShine\Resources\Order\OrderFields;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Table\TableBuilder;
use Throwable;

/**
 * @extends DetailPage<OrderResource>
 */
class OrderDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return OrderFields::only([
            'id',
            'user_id',
            'scheme_id',
            'quantity',
            'price',
            'status',
            'created_at',
            'updated_at',
        ]);
    }

    protected function buttons(): ListOf
    {
        $buttons = parent::buttons();
        $order = $this->getItem();
        if ($order instanceof Order && $order->scheme_id !== null) {
            $buttons->add(ActionButton::make('Исходная сборка', app(SchemeResource::class)->getDetailPageUrl($order->scheme_id)));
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
        return [
            ...parent::bottomLayer(),
        ];
    }
}
