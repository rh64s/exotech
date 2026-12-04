<?php

declare(strict_types=1);

namespace App\MoonShine\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Scheme;
use App\MoonShine\Resources\Order\OrderResource;
use App\Notifications\OrderStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use MoonShine\Laravel\Http\Controllers\MoonShineController;
use MoonShine\Support\Enums\ToastType;

final class OrderStatusController extends MoonShineController
{
    public function __invoke(Request $request, Order $order, OrderStatus $status): RedirectResponse
    {
        $changed = DB::transaction(function () use ($order, $status): bool {
            if (! in_array($status, $order->status->nextStatuses(), true)) {
                return false;
            }

            if ($status === OrderStatus::IN_PROGRESS && $order->scheme_id !== null) {
                $scheme = Scheme::query()->lockForUpdate()->find($order->scheme_id);
                if (! $scheme?->completed) {
                    return false;
                }
            }

            return Order::query()->whereKey($order->id)
                ->where('status', $order->status->value)
                ->where('scheme_id', $order->scheme_id)
                ->update(['status' => $status->value]) === 1;
        });

        if (! $changed && $request->expectsJson()) {
            abort(409, 'Действие недоступно для текущего состояния заявки.');
        }

        if ($changed) {
            $order->user?->notify((new OrderStatusChanged($order->id, $status))->afterCommit());
            toast('Статус заявки обновлён.', ToastType::SUCCESS);
        } else {
            toast('Действие недоступно для текущего состояния заявки.', ToastType::ERROR);
        }

        return redirect()->to(app(OrderResource::class)->getDetailPageUrl($order->id));
    }
}
