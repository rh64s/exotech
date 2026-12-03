<?php

use App\Enums\OrderStatus;
use App\Models\BodyZone;
use App\Models\Module;
use App\Models\Order;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use Inertia\Testing\AssertableInertia as Assert;

function orderCustomer(): User
{
    return User::factory()->for(Role::firstOrCreate(['name' => 'client']))->create();
}

test('confirming a personal scheme starts checkout and requires a separate order submission', function () {
    $scheme = Scheme::factory()->for(orderCustomer())->create();
    $scheme->frame->module->update(['price' => '105.29']);
    $checkout = route('orders.create', $scheme);
    $this->actingAs($scheme->user);

    $this->get($checkout)->assertRedirect(route('schemes.show', $scheme));
    $this->post(route('schemes.complete', $scheme))->assertRedirect($checkout);
    expect($scheme->refresh()->completed)->toBeTrue();
    $this->assertDatabaseEmpty('orders');

    $page = $this->get($checkout)->assertInertia(fn (Assert $page) => $page
        ->component('orders/Create')->where('unitPrice', 10529));
    $this->post(route('orders.store', $scheme), [
        'quantity' => 3,
        'quote' => $page->viewData('page')['props']['quote'],
        'price' => 1,
        'user_id' => User::factory()->create()->id,
    ])->assertRedirect();

    $order = Order::sole();
    expect($order->price)->toBe('315.87')
        ->and($order->quantity)->toBe(3)
        ->and($order->scheme->is($scheme))->toBeTrue()
        ->and($order->user->is($scheme->user))->toBeTrue()
        ->and($order->status)->toBe(OrderStatus::ON_CONSIDER);
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page
        ->component('orders/Show')->where('source.id', $scheme->id)->where('order.quantity', 3));
});

test('a customer can order an official scheme directly without creating a personal copy', function () {
    $scheme = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $customer = orderCustomer();
    $scheme->frame->module->update(['price' => '41.10']);
    $this->get(route('orders.create', $scheme))->assertRedirect(route('login'));
    $this->actingAs($customer);

    $page = $this->get(route('orders.create', $scheme))->assertInertia(fn (Assert $page) => $page->where('official', true));
    $this->post(route('orders.store', $scheme), ['quantity' => 2, 'quote' => $page->viewData('page')['props']['quote']])->assertSessionHasNoErrors();

    expect(Order::whereBelongsTo($scheme)->sole()->price)->toBe('82.20');
    expect($customer->schemes()->exists())->toBeFalse();
});

test('active orders freeze a scheme until all are closed, and order history keeps the link', function () {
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
    $this->post(route('orders.store', $scheme), ['quantity' => 1, 'quote' => $page->viewData('page')['props']['quote']])->assertSessionHasNoErrors();
    $order = Order::sole();
    $other = Order::factory()->for($scheme->user)->for($scheme)->create(['status' => OrderStatus::IN_PROGRESS]);
    $this->delete(route('schemes.reopen', $scheme))->assertSessionHasErrors('scheme');
    expect($scheme->refresh()->completed)->toBeTrue();
    $order->update(['status' => OrderStatus::COMPLETED]);
    $this->delete(route('schemes.reopen', $scheme))->assertSessionHasErrors('scheme');
    $other->update(['status' => OrderStatus::DENIED]);

    $this->delete(route('schemes.reopen', $scheme))->assertRedirect(route('schemes.show', $scheme));
    $this->delete(route('schemes.remove', [$scheme, $part]))->assertSessionHasNoErrors();
    $this->delete(route('schemes.destroy', $scheme))->assertSessionHasErrors('scheme');
    $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('source.id', $scheme->id));
    expect($order->refresh()->scheme_id)->toBe($scheme->id);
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
    ])->assertRedirect($checkout)->assertSessionHasErrors('quote');
    $this->assertDatabaseEmpty('orders');
});

test('drafts cannot be ordered even by their owner', function () {
    $scheme = Scheme::factory()->for(orderCustomer())->create();

    $this->actingAs($scheme->user)->post(route('orders.store', $scheme), [
        'quantity' => 1, 'quote' => str_repeat('0', 64),
    ])->assertSessionHasErrors('scheme');
    $this->assertDatabaseEmpty('orders');
});

test('checkout validates the number of assemblies', function (mixed $quantity) {
    $scheme = Scheme::factory()->for(orderCustomer())->completed()->create();

    $this->actingAs($scheme->user)->post(route('orders.store', $scheme), [
        'quantity' => $quantity, 'quote' => str_repeat('0', 64),
    ])->assertSessionHasErrors('quantity');
    $this->assertDatabaseEmpty('orders');
})->with([null, 0, 1.5, 1001]);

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

test('support accounts cannot start or submit checkout', function (string $role) {
    $scheme = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $staff = User::factory()->for(Role::factory()->state(['name' => $role]))->create();

    $this->actingAs($staff)->get(route('orders.create', $scheme))->assertForbidden();
    $this->post(route('orders.store', $scheme), ['quantity' => 1])->assertForbidden();
    $this->get(route('orders.index'))->assertForbidden();
    $this->assertDatabaseEmpty('orders');
})->with(['expert', 'admin']);

test('an administrator cannot reopen an official scheme with an active order', function () {
    $scheme = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $order = Order::factory()->for($scheme)->create(['status' => OrderStatus::ON_CONSIDER]);
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $url = route('moonshine.crud.update', ['resourceUri' => app(SchemeResource::class)->getUriKey(), 'resourceItem' => $scheme->id]);
    $data = $scheme->only(['frame_id', 'name', 'description', 'official']);

    $this->actingAs($admin)->putJson($url, $data + ['completed' => 0], ['X-Requested-With' => 'XMLHttpRequest'])->assertUnprocessable();
    expect($scheme->refresh()->completed)->toBeTrue();
    $order->update(['status' => OrderStatus::DENIED]);
    $this->putJson($url, $data + ['completed' => 0])->assertOk();
    expect($scheme->refresh()->completed)->toBeFalse();
});

test('an administrator cannot reactivate an order on a draft scheme', function () {
    $scheme = Scheme::factory()->create();
    $order = Order::factory()->for($scheme)->create(['status' => OrderStatus::DENIED]);
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $url = route('moonshine.crud.update', ['resourceUri' => app(OrderResource::class)->getUriKey(), 'resourceItem' => $order->id]);

    $this->actingAs($admin)->putJson($url, ['status' => OrderStatus::IN_PROGRESS->value], ['X-Requested-With' => 'XMLHttpRequest'])->assertUnprocessable();
    expect($order->refresh()->status)->toBe(OrderStatus::DENIED);
});
