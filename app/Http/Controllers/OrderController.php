<?php

namespace App\Http\Controllers;

use App\Http\Services\OrderService;
use App\Models\Order;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('orders/Index', [
            'orders' => $user->orders()->with('scheme:id,name')->latest('id')->simplePaginate(15)
                ->through(fn (Order $order): array => $this->orderData($order)),
        ]);
    }

    public function create(Request $request, Scheme $scheme, OrderService $orders): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $orders->authorizeScheme($user, $scheme);
        if (! $scheme->completed) {
            return to_route('schemes.show', $scheme)->withErrors(['scheme' => 'Перед заказом завершите сборку.']);
        }

        $quote = $orders->quote($scheme);

        return Inertia::render('orders/Create', [
            'scheme' => $scheme->only('id', 'name'),
            'official' => $scheme->isPublished(),
            'configuration' => $quote['configuration'],
            'unitPrice' => $quote['unitPrice'],
            'quote' => $quote['token'],
            'maxQuantity' => OrderService::MAX_QUANTITY,
        ]);
    }

    public function store(Request $request, Scheme $scheme, OrderService $orders): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $orders->authorizeScheme($user, $scheme);

        try {
            $validated = $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:'.OrderService::MAX_QUANTITY],
                'quote' => ['required', 'string', 'size:64'],
            ], attributes: ['quantity' => 'количество сборок', 'quote' => 'данные заказа']);
            $order = $orders->place($user, $scheme, (int) $validated['quantity'], $validated['quote']);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('orders.create', $scheme));
        }

        return to_route('orders.show', $order)->with('success', 'Заказ отправлен на рассмотрение.');
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($request->user()?->getAuthIdentifier() === $order->user_id, 404);
        $order->load('scheme');
        $scheme = $order->scheme;

        return Inertia::render('orders/Show', [
            'order' => $this->orderData($order),
            'source' => match (true) {
                $scheme === null => null,
                $scheme->isPublished() => ['id' => $scheme->id, 'official' => true],
                $scheme->user_id === $order->user_id => ['id' => $scheme->id, 'official' => false],
                default => null,
            },
        ]);
    }

    /** @return array{id: int, scheme_name: ?string, price: string, quantity: int, status: string} */
    private function orderData(Order $order): array
    {
        return [
            'id' => $order->id,
            'scheme_name' => $order->scheme?->name,
            'price' => $order->price,
            'quantity' => $order->quantity,
            'status' => $order->status->toString(),
        ];
    }
}
