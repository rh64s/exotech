<?php

use App\Enums\OrderStatus;
use App\Models\BodyZone;
use App\Models\Module;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\MoonShine\Resources\Order\OrderResource;
use App\Notifications\OrderPlaced;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function orderCustomer(): User
{
    return User::factory()->for(Role::firstOrCreate(['name' => 'client']))->create();
}

test('completing a personal scheme returns to the constructor without placing an order', function () {
    Notification::fake();
    $scheme = Scheme::factory()->for(orderCustomer())->create();
    $scheme->frame->module->update(['price' => '105.29']);
    $checkout = route('orders.create', $scheme);
    $this->actingAs($scheme->user);

    $this->get($checkout)->assertRedirect(route('schemes.show', $scheme));
    $this->post(route('schemes.complete', $scheme))->assertRedirect(route('schemes.show', $scheme));
    expect($scheme->refresh()->completed)->toBeTrue();
    $this->assertDatabaseEmpty('orders');
    Notification::assertNothingSent();

    $page = $this->get($checkout)->assertInertia(fn (Assert $page) => $page
        ->component('orders/Create')->where('unitPrice', 10529)->where('maxQuantity', 10));
    $this->post(route('orders.store', $scheme), [
        'quantity' => 3,
        'quote' => $page->viewData('page')['props']['quote'],
        'items' => [
            [
                'height_cm' => 161,
                'weight_kg' => 60,
                'inseam_cm' => 72,
                'torso_length_cm' => 48,
                'waist_circumference_cm' => 76,
                'shoulder_width_cm' => 38,
                'hip_circumference_cm' => 96,
            ],
            ['height_cm' => 178, 'weight_kg' => ''],
            ['height_cm' => 187],
        ],
        'price' => 1,
        'user_id' => User::factory()->create()->id,
    ])->assertRedirect();

    $order = Order::sole();
    expect($order->price)->toBe('315.87')
        ->and($order->quantity)->toBe(3)
        ->and($order->scheme->is($scheme))->toBeTrue()
        ->and($order->user->is($scheme->user))->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::ON_CONSIDER);
    $this->assertDatabaseCount('order_items', 3);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'position' => 1,
        'height_cm' => 161,
        'weight_kg' => 60,
        'inseam_cm' => 72,
        'torso_length_cm' => 48,
        'waist_circumference_cm' => 76,
        'shoulder_width_cm' => 38,
        'hip_circumference_cm' => 96,
    ]);
    Notification::assertSentTo($scheme->user, OrderPlaced::class, fn (OrderPlaced $notification, array $channels): bool => $notification->orderId === $order->id
        && $notification->quantity === 3 && $notification->price === '315.87' && $channels === ['mail']);
    Notification::assertCount(1);
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->component('orders/Show')->where('source.id', $scheme->id)->where('order.quantity', 3)
        ->has('items', 3)
        ->where('items.0.height_cm', 161)
        ->where('items.1.height_cm', 178)
        ->where('items.1.weight_kg', null)
        ->where('items.2.height_cm', 187));
});

test('a customer can order ten exoskeletons from an official scheme without creating a personal copy', function () {
    $scheme = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $customer = orderCustomer();
    $scheme->frame->module->update(['price' => '41.10']);
    $this->get(route('orders.create', $scheme))->assertRedirect(route('login'));
    $this->actingAs($customer);

    $page = $this->get(route('orders.create', $scheme))->assertInertia(fn (Assert $page) => $page->where('official', true));
    $this->post(route('orders.store', $scheme), [
        'quantity' => 10,
        'quote' => $page->viewData('page')['props']['quote'],
        'items' => array_fill(0, 10, ['height_cm' => 170]),
    ])->assertSessionHasNoErrors();

    expect(Order::whereBelongsTo($scheme)->sole()->price)->toBe('411.00');
    $this->assertDatabaseCount('order_items', 10);
    expect($customer->schemes()->exists())->toBeFalse();
});

test('active orders prevent reopening or deleting a scheme, and closed orders survive deletion', function () {
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['weight_g' => 10, 'price' => '1.50']);
    $scheme->frame->update(['max_total_weight_g' => $scheme->frame->module->weight_g + 50]);
    $slot = $scheme->frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 3]);
    $payload = ['frame_slot_id' => $slot->id, 'module_id' => $module->id];
    $part = $scheme->installations()->create($payload);
    $scheme->installations()->create($payload);
    $this->actingAs($scheme->user);

    $this->post(route('schemes.install', $scheme), $payload)->assertSessionHasErrors('scheme');
    $this->delete(route('schemes.remove', [$scheme, $part]))->assertSessionHasErrors('scheme');
    $page = $this->get(route('orders.create', $scheme))->assertInertia(fn (Assert $page) => $page
        ->where('configuration.parts.0.quantity', 2));
    $this->post(route('orders.store', $scheme), [
        'quantity' => 1,
        'quote' => $page->viewData('page')['props']['quote'],
        'items' => [['height_cm' => 170]],
    ])->assertSessionHasNoErrors();
    $order = Order::sole();
    $other = Order::factory()->for($scheme->user)->for($scheme)->create(['status' => OrderStatus::IN_PROGRESS]);
    $this->delete(route('schemes.reopen', $scheme))->assertSessionHasErrors('scheme');
    $this->delete(route('schemes.destroy', $scheme))->assertSessionHasErrors([
        'scheme' => 'Нельзя удалить сборку, пока по ней есть активные заказы.',
    ]);
    expect($scheme->refresh()->completed)->toBeTrue();
    $order->update(['status' => OrderStatus::COMPLETED]);
    $this->delete(route('schemes.reopen', $scheme))->assertSessionHasErrors('scheme');
    $other->update(['status' => OrderStatus::DENIED]);

    $this->delete(route('schemes.reopen', $scheme))->assertRedirect(route('schemes.show', $scheme));
    $this->delete(route('schemes.remove', [$scheme, $part]))->assertSessionHasNoErrors();
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('source.id', $scheme->id));

    $this->delete(route('schemes.destroy', $scheme))->assertRedirect(route('schemes.index'));

    $this->assertModelMissing($scheme);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'scheme_id' => null, 'status' => OrderStatus::COMPLETED->value]);
    $this->assertDatabaseHas('orders', ['id' => $other->id, 'scheme_id' => null, 'status' => OrderStatus::DENIED->value]);
    $this->get(route('orders.show', $order))
        ->assertInertia(fn (Assert $page) => $page->where('source', null)->where('items.0.height_cm', 170));
});

test('checkout rejects a stale price and never replaces an accepted quote silently', function () {
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();
    $this->actingAs($scheme->user);
    $checkout = route('orders.create', $scheme);
    $page = $this->get($checkout);
    $scheme->frame->module->update(['price' => $scheme->frame->module->price + 100]);

    $this->post(route('orders.store', $scheme), [
        'quantity' => 1,
        'quote' => $page->viewData('page')['props']['quote'],
        'items' => [['height_cm' => 170]],
    ])->assertRedirect($checkout)->assertSessionHasErrors('quote');
    $this->assertDatabaseEmpty('orders');
});

test('drafts cannot be ordered even by their owner', function () {
    Notification::fake();
    $scheme = Scheme::factory()->for(orderCustomer())->create();

    $this->actingAs($scheme->user)->post(route('orders.store', $scheme), [
        'quantity' => 1, 'quote' => str_repeat('0', 64), 'items' => [['height_cm' => 170]],
    ])->assertSessionHasErrors('scheme');
    $this->assertDatabaseEmpty('orders');
    Notification::assertNothingSent();
});

test('checkout validates the number of exoskeletons', function (mixed $quantity) {
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();

    $this->actingAs($scheme->user)->post(route('orders.store', $scheme), [
        'quantity' => $quantity, 'quote' => str_repeat('0', 64), 'items' => [['height_cm' => 170]],
    ])->assertSessionHasErrors('quantity');
    $this->assertDatabaseEmpty('orders');
})->with([null, 0, 1.5, 11]);

test('checkout rejects a missing, mismatched, or invalid set of measurements', function (array $items, string $field, string $message) {
    Notification::fake();
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();
    $checkout = route('orders.create', $scheme);
    $this->actingAs($scheme->user);
    $page = $this->get($checkout);

    $this->post(route('orders.store', $scheme), [
        'quantity' => 1,
        'quote' => $page->viewData('page')['props']['quote'],
        'items' => $items,
    ])->assertRedirect($checkout)->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseEmpty('orders');
    $this->assertDatabaseEmpty('order_items');
    Notification::assertNothingSent();
})->with([
    'missing measurements' => [[], 'items', 'Укажите мерки для каждого экземпляра.'],
    'too many measurement sets' => [[['height_cm' => 170], ['height_cm' => 181]], 'items', 'Число наборов мерок должно совпадать с количеством экзоскелетов.'],
    'height is missing' => [[['weight_kg' => 70]], 'items.0.height_cm', 'Укажите рост.'],
    'height is outside the range' => [[['height_cm' => 251]], 'items.0.height_cm', 'Введите значение от 80 до 250.'],
    'weight must be a whole number' => [[['height_cm' => 170, 'weight_kg' => 61.5]], 'items.0.weight_kg', 'Введите целое число.'],
]);

test('an administrator can see the measurements for each exoskeleton in an order', function () {
    $order = Order::factory()->has(OrderItem::factory()->state(['height_cm' => 179]), 'items')->create();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();

    $this->actingAs($admin)->get(app(OrderResource::class)->getDetailPageUrl($order->id))
        ->assertOk()
        ->assertSeeText('Мерки пользователей')
        ->assertSeeText('Рост, см')
        ->assertSeeText('179');
});

test('another customer cannot complete a private scheme, order it, or see its order', function () {
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();
    $order = Order::factory()->for($scheme->user)->for($scheme)->create();
    $this->actingAs(orderCustomer());

    $this->post(route('schemes.complete', $scheme))->assertForbidden();
    $this->get(route('orders.create', $scheme))->assertNotFound();
    $this->post(route('orders.store', $scheme), ['quantity' => 1])->assertNotFound();
    $this->get(route('orders.show', $order))->assertNotFound();
    $this->get(route('orders.index'))->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));
});

test('support accounts can complete their own scheme but cannot use personal checkout', function (string $role) {
    $staff = User::factory()->for(Role::factory()->state(['name' => $role]))->create();
    $scheme = Scheme::factory()->for($staff)->create();

    $this->actingAs($staff)->post(route('schemes.complete', $scheme))
        ->assertRedirect(route('schemes.show', $scheme));
    expect($scheme->refresh()->completed)->toBeTrue();
    $this->get(route('schemes.show', $scheme))->assertInertia(fn (Assert $page) => $page
        ->where('scheme.completed', true)
        ->where('auth.canOrder', false));
    $this->get(route('orders.create', $scheme))->assertForbidden();
    $this->post(route('orders.store', $scheme), ['quantity' => 1])->assertForbidden();
    $this->get(route('orders.index'))->assertForbidden();
    $this->assertDatabaseEmpty('orders');
})->with(['expert', 'admin']);

test('unpublishing preserves existing orders and still blocks editing the composition until orders close', function () {
    $scheme = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $order = Order::factory()->for($scheme)->create(['status' => OrderStatus::ON_CONSIDER]);
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();

    $this->actingAs($admin)->delete(route('staff.schemes.unpublish', $scheme))
        ->assertRedirect(route('schemes.show', $scheme));
    $this->get(route('catalog.builds.show', $scheme))->assertNotFound();
    $this->delete(route('schemes.reopen', $scheme))->assertSessionHasErrors('scheme');
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'scheme_id' => $scheme->id]);
    $this->assertDatabaseHas('schemes', ['id' => $scheme->id, 'completed' => true, 'official' => false]);

    $order->update(['status' => OrderStatus::DENIED]);
    $this->delete(route('schemes.reopen', $scheme))->assertRedirect(route('schemes.show', $scheme));
    $this->assertDatabaseHas('schemes', ['id' => $scheme->id, 'completed' => false]);
});

test('an administrator cannot accept a pending order on a draft scheme', function () {
    $scheme = Scheme::factory()->create();
    $order = Order::factory()->for($scheme)->withStatus(OrderStatus::ON_CONSIDER)->create();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();

    $this->actingAs($admin)->postJson(route('moonshine.orders.status', [$order, OrderStatus::IN_PROGRESS->value]))
        ->assertConflict();
    expect($order->refresh()->status)->toBe(OrderStatus::ON_CONSIDER);
});

test('an administrator cannot reactivate a rejected order through the old editor', function () {
    $scheme = Scheme::factory()->create();
    $order = Order::factory()->for($scheme)->create(['status' => OrderStatus::DENIED]);
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $url = route('moonshine.crud.update', ['resourceUri' => app(OrderResource::class)->getUriKey(), 'resourceItem' => $order->id]);

    $this->actingAs($admin)->putJson($url, ['status' => OrderStatus::IN_PROGRESS->value])->assertForbidden();
    expect($order->refresh()->status)->toBe(OrderStatus::DENIED);
});
