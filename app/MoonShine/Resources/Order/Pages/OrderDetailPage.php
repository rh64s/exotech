<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\Order\Pages;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\MoonShine\Resources\Order\OrderFields;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Number;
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
        if ($order instanceof Order && $order->scheme_id !== null && auth()->user()?->hasRole('admin')) {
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
        $components = parent::mainLayer();
        $order = $this->getItem();
        if (! $order instanceof Order) {
            return $components;
        }

        $order->loadMissing('items');
        if ($order->items->isEmpty()) {
            return $components;
        }

        $fields = [Number::make('Экзоскелет №', 'position')];
        foreach (OrderItem::MEASUREMENT_FIELDS as $key => $field) {
            $fields[] = Number::make("{$field['label']}, {$field['unit']}", $key);
        }

        return [
            ...$components,
            Box::make('Мерки пользователей', [
                TableBuilder::make($fields, $order->items->toArray()),
            ]),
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
        $order = $this->getItem();
        if (! $order instanceof Order || $order->status->nextStatuses() === []) {
            return $components;
        }

        $forms = [];
        foreach ($order->status->nextStatuses() as $status) {
            $label = match ($status) {
                OrderStatus::IN_PROGRESS => 'Принять',
                OrderStatus::DENIED => 'Отклонить',
                OrderStatus::COMPLETED => 'Отметить выполненной',
                OrderStatus::ON_CONSIDER => $status->toString(),
            };
            $forms[] = FormBuilder::make(route('moonshine.orders.status', [$order, $status->value]))
                ->submit($label, ['class' => $status === OrderStatus::DENIED ? 'btn-error' : 'btn-primary']);
        }

        return [...$components, Flex::make($forms)];
    }
}
