<?php

use App\Enums\OrderStatus;
use App\Mail\ExpertAccountCreated;
use App\Models\AttachmentInterface;
use App\Models\BodyZone;
use App\Models\Module;
use App\Models\Order;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\MoonShine\Resources\AttachmentInterface\AttachmentInterfaceResource;
use App\MoonShine\Resources\BodyZone\BodyZoneResource;
use App\MoonShine\Resources\Characteristic\CharacteristicResource;
use App\MoonShine\Resources\Chat\ChatResource;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use App\MoonShine\Resources\Message\MessageResource;
use App\MoonShine\Resources\Module\ModuleResource;
use App\MoonShine\Resources\ModuleCharacteristic\ModuleCharacteristicResource;
use App\MoonShine\Resources\ModuleType\ModuleTypeResource;
use App\MoonShine\Resources\Order\OrderResource;
use App\MoonShine\Resources\Role\RoleResource;
use App\MoonShine\Resources\Scheme\SchemeResource;
use App\MoonShine\Resources\User\UserResource;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use MoonShine\Laravel\Resources\ModelResource;
use Symfony\Component\Mailer\Exception\TransportException;

test('an administrator can only create an expert and the generated password is delivered by email', function () {
    Mail::fake();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    Role::factory()->create(['name' => 'expert']);
    $resource = app(UserResource::class);
    $fields = User::factory()->make()->only('name', 'surname', 'email', 'phone', 'patronymic');

    $this->actingAs($admin)->get($resource->getFormPageUrl())->assertOk()
        ->assertDontSee('name="role_id"', false)->assertDontSee('name="password"', false);
    $this->postJson(route('moonshine.crud.store', $resource->getUriKey()), $fields + [
        'role_id' => $admin->role_id,
        'password' => 'submitted-password',
        'blocked' => true,
    ])->assertCreated();

    $expert = User::query()->where('email', $fields['email'])->sole();
    expect($expert->hasRole('expert'))->toBeTrue();
    expect($expert->blocked)->toBeFalse();
    expect(Hash::check('submitted-password', $expert->password))->toBeFalse();
    Mail::assertSent(ExpertAccountCreated::class, function (ExpertAccountCreated $mail) use ($expert): bool {
        preg_match('/Ваш пароль для входа: ([a-z0-9]{32})/i', $mail->render(), $matches);

        return $mail->hasTo($expert->email) && isset($matches[1]) && Hash::check($matches[1], $expert->password);
    });
});

test('expert creation rejects a duplicate email without sending a password', function () {
    Mail::fake();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $fields = User::factory()->make(['email' => $admin->email])->only('name', 'surname', 'email', 'phone');

    $this->actingAs($admin)->postJson(route('moonshine.crud.store', app(UserResource::class)->getUriKey()), $fields)
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('users', 1);
    Mail::assertNothingSent();
});

test('expert creation refuses mail transports that write the password to logs', function () {
    config(['mail.default' => 'log']);
    Mail::fake();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    Role::factory()->create(['name' => 'expert']);
    $fields = User::factory()->make()->only('name', 'surname', 'email', 'phone');

    $this->actingAs($admin)->postJson(route('moonshine.crud.store', app(UserResource::class)->getUriKey()), $fields, ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertUnprocessable();

    $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
    Mail::assertNothingSent();
});

test('expert creation rolls back when mail delivery fails', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.url' => null]);
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    Role::factory()->create(['name' => 'expert']);
    $fields = User::factory()->make()->only('name', 'surname', 'email', 'phone');
    Mail::shouldReceive('mailer')->once()->with('smtp')->andThrow(new TransportException('Internal SMTP error'));

    $this->actingAs($admin)->postJson(route('moonshine.crud.store', app(UserResource::class)->getUriKey()), $fields, ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertUnprocessable()->assertDontSee('Internal SMTP error');

    $this->assertDatabaseMissing('users', ['email' => $fields['email']]);
});

test('experts can read users but cannot create, block or delete them', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $target = User::factory()->create();
    $resource = app(UserResource::class);

    $this->actingAs($expert)->get($resource->getDetailPageUrl($target->id))->assertOk()
        ->assertSee('Сборки пользователя')->assertDontSee('Заблокировать пользователя');
    $this->get($resource->getFormPageUrl())->assertForbidden();
    $this->postJson(route('moonshine.crud.store', $resource->getUriKey()), [])->assertForbidden();
    $this->postJson(route('moonshine.users.blocked', $target), ['blocked' => true])->assertForbidden();
    $this->deleteJson(route('moonshine.crud.destroy', [$resource->getUriKey(), $target->id]))->assertForbidden();

    expect($target->refresh()->blocked)->toBeFalse();
    $this->assertNotSoftDeleted($target);
});

test('an administrator cannot edit user data but can soft-delete the account without removing schemes or orders', function () {
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $target = User::factory()->create();
    $scheme = Scheme::factory()->for($target)->create();
    $order = Order::factory()->for($target)->for($scheme)->create();
    $resource = app(UserResource::class);
    $params = [$resource->getUriKey(), $target->id];

    $this->actingAs($admin)->get($resource->getFormPageUrl($target->id))->assertForbidden();
    $this->putJson(route('moonshine.crud.update', $params), ['name' => 'Edited'])->assertForbidden();
    $this->deleteJson(route('moonshine.crud.destroy', $params))->assertOk();

    $this->assertSoftDeleted($target);
    $this->assertDatabaseHas('schemes', ['id' => $scheme->id, 'user_id' => $target->id]);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $target->id, 'scheme_id' => $scheme->id]);
    expect($target->fresh()->name)->not->toBe('Edited');
});

test('an expert can follow the link to the owner’s assemblies and read but not modify them', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $target = User::factory()->create();
    $owned = Scheme::factory()->for($target)->create(['name' => 'Selected owner assembly']);
    $slot = $owned->frame->slots()->create([
        'body_zone_id' => BodyZone::factory()->create()->id,
        'attachment_interface_id' => AttachmentInterface::factory()->create()->id,
        'quantity' => 1,
    ]);
    $module = Module::factory()->create(['name' => 'Installed support module']);
    $owned->installations()->create(['frame_slot_id' => $slot->id, 'module_id' => $module->id]);
    Scheme::factory()->for($expert)->create(['name' => 'Different owner assembly']);
    $resource = app(SchemeResource::class);
    $index = $resource->getOwnerIndexUrl($target->id);

    $this->actingAs($expert)->get(app(UserResource::class)->getDetailPageUrl($target->id))
        ->assertOk()->assertSee($index);
    $this->get($index)->assertOk();
    parse_str(parse_url($index, PHP_URL_QUERY) ?? '', $filters);
    $this->getJson(route('moonshine.crud.index', ['resourceUri' => $resource->getUriKey(), ...$filters]))
        ->assertOk()->assertSee('Selected owner assembly')->assertDontSee('Different owner assembly');
    $this->get($resource->getDetailPageUrl($owned->id))->assertOk()->assertSee('Installed support module');
    $this->get($resource->getFormPageUrl($owned->id))->assertForbidden();
    $this->putJson(route('moonshine.crud.update', [$resource->getUriKey(), $owned->id]), ['name' => 'Edited'])->assertForbidden();
    $this->postJson('/'.trim(config('moonshine.prefix'), '/')."/schemes/{$owned->id}/installations")->assertMethodNotAllowed();
    $this->deleteJson(route('moonshine.crud.destroy', [$resource->getUriKey(), $owned->id]))->assertForbidden();
});

test('physically deleting a user cascades to personal schemes but leaves shared schemes', function () {
    $owner = User::factory()->create();
    $personal = Scheme::factory()->for($owner)->create();
    $shared = Scheme::factory()->for($personal->frame)->create(['user_id' => null]);

    $owner->forceDelete();

    $this->assertModelMissing($personal);
    $this->assertModelExists($shared);
});

test('MoonShine links to the site, forbids scheme edits and lets administrators delete only schemes without active orders', function () {
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $resource = app(SchemeResource::class);
    $unused = Scheme::factory()->create(['user_id' => null]);
    $ordered = Scheme::factory()->for($unused->frame)->create(['user_id' => null]);
    $order = Order::factory()->for($ordered)->withStatus(OrderStatus::ON_CONSIDER)->create();

    $this->actingAs($admin)->get($resource->getIndexPageUrl())->assertOk()->assertSee(route('staff.schemes.index'));
    $this->get($resource->getFormPageUrl())->assertForbidden();
    $this->get($resource->getFormPageUrl($unused->id))->assertForbidden();
    $this->postJson(route('moonshine.crud.store', $resource->getUriKey()), [])->assertForbidden();
    $this->putJson(route('moonshine.crud.update', [$resource->getUriKey(), $unused->id]), ['name' => 'Edited'])->assertForbidden();
    $this->deleteJson(route('moonshine.crud.destroy', [$resource->getUriKey(), $ordered->id]), [], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.scheme.0', 'Нельзя удалить сборку, пока по ней есть активные заказы.');
    $this->deleteJson(route('moonshine.crud.destroy', [$resource->getUriKey(), $unused->id]))->assertOk();

    $this->assertModelMissing($unused);
    $this->assertModelExists($ordered);
    $this->assertModelExists($order);
});

test('user filters can combine a text match with the unblocked state', function () {
    $role = Role::factory()->create(['name' => 'expert']);
    $expert = User::factory()->for($role)->create();
    User::factory()->create(['surname' => 'Target match', 'email' => 'included@example.com']);
    User::factory()->create(['surname' => 'Target blocked', 'email' => 'blocked@example.com', 'blocked' => true]);
    User::factory()->create(['surname' => 'Not related', 'email' => 'unrelated@example.com']);

    $this->actingAs($expert)->getJson(route('moonshine.crud.index', [
        'resourceUri' => app(UserResource::class)->getUriKey(),
        'filter' => ['surname' => 'Target', 'blocked' => '0'],
    ]))->assertOk()->assertSee('included@example.com')->assertDontSee('blocked@example.com')->assertDontSee('unrelated@example.com');
});

test('each MoonShine resource list exposes a filter form', function (string $resourceClass, string $filter) {
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    /** @var ModelResource $resource */
    $resource = app($resourceClass);

    $this->actingAs($admin)->get($resource->getIndexPageUrl())->assertOk()
        ->assertSee('name="filter['.$filter.']"', false);
})->with([
    'attachment interfaces' => [AttachmentInterfaceResource::class, 'name'],
    'body zones' => [BodyZoneResource::class, 'name'],
    'characteristics' => [CharacteristicResource::class, 'name'],
    'chats' => [ChatResource::class, 'name'],
    'frames' => [FrameResource::class, 'support_type'],
    'frame slots' => [FrameSlotResource::class, 'body_zone_id'],
    'messages' => [MessageResource::class, 'content'],
    'modules' => [ModuleResource::class, 'name'],
    'module characteristics' => [ModuleCharacteristicResource::class, 'characteristic_id'],
    'module types' => [ModuleTypeResource::class, 'name'],
    'orders' => [OrderResource::class, 'status'],
    'roles' => [RoleResource::class, 'name'],
    'schemes' => [SchemeResource::class, 'user_id'],
    'users' => [UserResource::class, 'surname'],
]);
