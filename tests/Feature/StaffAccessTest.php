<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use App\MoonShine\Resources\Module\ModuleResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Role\RoleResource;
use App\MoonShine\Resources\User\UserResource;
use App\Notifications\OrderStatusChanged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

test('an expert can browse the catalogue and user list but cannot administer accounts', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $target = User::factory()->create();
    $userResource = app(UserResource::class);
    $roleResource = app(RoleResource::class);

    $this->actingAs($expert)->get(route('moonshine.index'))->assertOk();
    $this->get(app(ModuleResource::class)->getIndexPageUrl())->assertOk();
    $this->get($userResource->getIndexPageUrl())->assertOk();
    $this->get($roleResource->getIndexPageUrl())->assertForbidden();
    $this->putJson(route('moonshine.crud.update', [
        $userResource->getUriKey(), $target->id,
    ]), ['blocked' => true, 'role_id' => $expert->role_id])->assertForbidden();

    expect($target->refresh()->blocked)->toBeFalse()
        ->and($target->role_id)->not->toBe($expert->role_id);
});

test('an administrator can block and unblock an account and blocking ends an existing session', function () {
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $target = User::factory()->create();
    $blockUrl = route('moonshine.users.blocked', $target);
    $sessionKey = Auth::guard('web')->getName();

    $this->actingAs($admin)->post($blockUrl, ['blocked' => 1])->assertRedirect();
    expect($target->refresh()->blocked)->toBeTrue();

    Auth::forgetGuards();
    $this->withSession([$sessionKey => $target->id])->getJson(route('orders.index'))->assertForbidden();
    $this->assertGuest();
    $this->post(route('login.store'), ['login' => $target->email, 'password' => 'password'])
        ->assertInvalid('login');

    $this->actingAs($admin)->post($blockUrl, ['blocked' => 0])->assertRedirect();
    expect($target->refresh()->blocked)->toBeFalse();

    Auth::forgetGuards();
    $this->post(route('login.store'), ['login' => $target->email, 'password' => 'password'])
        ->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($target);
});

test('a blocked staff member cannot use the MoonShine session', function () {
    $staff = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create(['blocked' => true]);

    $this->actingAs($staff)->getJson(route('moonshine.index'))->assertForbidden();
    $this->assertGuest();
});

test('staff can process an order only through its available actions', function (string $role, OrderStatus $decision) {
    Notification::fake();
    $staff = User::factory()->for(Role::factory()->state(['name' => $role]))->create();
    $order = Order::factory()->withStatus(OrderStatus::ON_CONSIDER)->create();
    $detail = app(OrderResource::class)->getDetailPageUrl($order->id);

    $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Принять')->assertSee('Отклонить');
    $this->post(route('moonshine.orders.status', [$order, $decision->value]))->assertRedirect($detail);
    expect($order->refresh()->status)->toBe($decision);

    $this->postJson(route('moonshine.orders.status', [$order, OrderStatus::DENIED->value]))->assertConflict();
    Notification::assertSentTo($order->user, OrderStatusChanged::class, fn (OrderStatusChanged $notification, array $channels): bool => $notification->orderId === $order->id
        && $notification->status === $decision && $channels === ['mail']);
    Notification::assertCount(1);
    $this->get($detail)->assertOk()->assertDontSee('Принять')->assertDontSee('Отклонить');
})->with([
    'expert accepts' => ['expert', OrderStatus::IN_PROGRESS],
    'administrator rejects' => ['admin', OrderStatus::DENIED],
]);

test('staff can finish an order in progress', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $order = Order::factory()->withStatus(OrderStatus::IN_PROGRESS)->create();

    $this->actingAs($expert)->post(route('moonshine.orders.status', [$order, OrderStatus::COMPLETED->value]))
        ->assertRedirect(app(OrderResource::class)->getDetailPageUrl($order->id));
    expect($order->refresh()->status)->toBe(OrderStatus::COMPLETED);
});

test('a customer cannot change the status of their own order through the staff panel', function () {
    $customer = User::factory()->for(Role::factory()->state(['name' => 'client']))->create();
    $order = Order::factory()->for($customer)->withStatus(OrderStatus::ON_CONSIDER)->create();

    $this->actingAs($customer)->post(route('moonshine.orders.status', [$order, OrderStatus::IN_PROGRESS->value]))
        ->assertRedirect(route('home'));
    expect($order->refresh()->status)->toBe(OrderStatus::ON_CONSIDER);
});
