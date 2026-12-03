<?php

use App\Enums\AttachmentInterfaceType;
use App\Enums\CharacteristicsType;
use App\Enums\FrameSupportType;
use App\Models\AttachmentInterface;
use App\Models\BodyZone;
use App\Models\Characteristic;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleType;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\MoonShine\Resources\Frame\FrameResource;
use App\MoonShine\Resources\FrameSlot\FrameSlotResource;
use App\MoonShine\Resources\Module\ModuleResource;
use Dom\HTMLDocument;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function inventoryAdmin(): User
{
    return User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
}

function frameFormData(): array
{
    return [
        'name' => 'Manual exoskeleton',
        'description' => 'Demo chassis',
        'weight_g' => 1300,
        'price' => '12500.25',
        'support_type' => 'passive',
        'max_total_weight_g' => 4500,
        'max_power_output' => 24,
    ];
}

test('both public catalogs include every support type unless the server filter is set', function () {
    foreach (FrameSupportType::cases() as $type) {
        $frame = Frame::factory()->create(['support_type' => $type]);
        Scheme::factory()->for($frame)->official()->completed()->create(['user_id' => null]);
    }

    $this->get(route('catalog.frames'))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 3)->has('support_types', 3));
    $this->get(route('catalog.builds.index'))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 3)->has('support_types', 3));

    $this->get(route('catalog.frames', ['support_type' => 'passive', 'sort' => 'weight_desc']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)->where('items.data.0.support_type_label', 'Пассивный'));
    $this->get(route('catalog.builds.index', ['support_type' => 'hybrid']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)->where('items.data.0.support_type_label', 'Гибридный'));
    $this->getJson(route('catalog.frames', ['support_type' => 'powered']))
        ->assertUnprocessable()->assertJsonValidationErrors('support_type');
});

test('a passive frame with a matching electrical mount can use an electrical accessory', function () {
    $scheme = Scheme::factory()->for(Frame::factory()->create([
        'support_type' => FrameSupportType::Passive,
        'max_total_weight_g' => 10000,
        'max_power_output' => 20,
    ]))->create();
    $interface = AttachmentInterface::factory()->create(['type' => AttachmentInterfaceType::Electrical]);
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create([
        'attachment_interface_id' => $interface->id,
        'weight_g' => 50,
    ]);
    $slot = $scheme->frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);

    $this->actingAs($scheme->user)->post(route('schemes.install', $scheme), [
        'frame_slot_id' => $slot->id,
        'module_id' => $module->id,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('scheme_modules', ['scheme_id' => $scheme->id, 'module_id' => $module->id]);
    $this->get(route('schemes.show', $scheme))->assertInertia(fn (Assert $page) => $page
        ->where('frameSupportTypeLabel', 'Пассивный'));
});

test('MoonShine saves a new frame and its base together and updates the same pair', function () {
    $this->actingAs(inventoryAdmin());
    $resource = app(FrameResource::class);
    $store = route('moonshine.inventory.frames.store');
    $characteristic = Characteristic::factory()->create([
        'name' => 'Длина платформы',
        'unit' => 'см',
        'data_type' => CharacteristicsType::Float,
    ]);
    $form = $this->get($resource->getFormPageUrl())->assertOk()->assertSee('Длина платформы (см)');
    $document = HTMLDocument::createFromString($form->getContent(), LIBXML_NOERROR);
    expect($document->querySelector('form[action="'.$store.'"] input[value="1"]')?->getAttribute(':name'))
        ->toBe("'characteristics_submitted'");

    $this->postJson($store, array_replace(frameFormData(), ['support_type' => 'unknown']))
        ->assertUnprocessable()->assertJsonValidationErrors('support_type');
    $this->assertDatabaseCount('modules', 0);

    $response = $this->post($store, frameFormData() + [
        'characteristics' => [['characteristic_id' => $characteristic->id, 'value' => '45.25']],
    ]);
    $frame = Frame::sole();
    $response->assertRedirect($resource->getFormPageUrl($frame->id));
    expect($frame->support_type)->toBe(FrameSupportType::Passive)
        ->and($frame->max_power_output)->toBe(24)
        ->and($frame->module->name)->toBe('Manual exoskeleton');
    $this->assertDatabaseHas('module_characteristics', [
        'module_id' => $frame->module_id,
        'characteristic_id' => $characteristic->id,
        'value_float' => 45.25,
    ]);
    $this->get($resource->getFormPageUrl($frame->id))->assertOk()->assertSee('Manual exoskeleton')
        ->assertSee('45.25')->assertSee('Крепления');

    $this->put(route('moonshine.inventory.frames.update', $frame), array_replace(frameFormData(), [
        'name' => 'Revised exoskeleton', 'support_type' => 'hybrid', 'max_power_output' => null,
    ]))->assertRedirect($resource->getFormPageUrl($frame->id));
    expect($frame->refresh()->support_type)->toBe(FrameSupportType::Hybrid)
        ->and($frame->max_power_output)->toBeNull()
        ->and($frame->module->name)->toBe('Revised exoskeleton');
    $this->assertDatabaseCount('modules', 1);
    $this->assertDatabaseCount('frames', 1);
});

test('MoonShine lists standalone modules separately and will not update a chassis as a module', function () {
    $frame = Frame::factory()->create();
    $this->actingAs(inventoryAdmin());
    $moduleResource = app(ModuleResource::class);
    $boolean = Characteristic::factory()->create(['data_type' => CharacteristicsType::Boolean]);
    $this->get($moduleResource->getFormPageUrl())->assertOk()
        ->assertSee(route('moonshine.inventory.modules.store'))->assertSee('Добавить характеристику');
    $payload = [
        'name' => 'Separate accessory',
        'price' => '229.00',
        'weight_g' => 100,
        'module_type_id' => ModuleType::factory()->create()->id,
    ];

    $response = $this->post(route('moonshine.inventory.modules.store'), $payload + [
        'characteristics' => [['characteristic_id' => $boolean->id, 'value' => '0']],
    ]);
    $module = Module::where('name', 'Separate accessory')->sole();
    $response->assertRedirect($moduleResource->getFormPageUrl($module->id));
    $this->assertDatabaseHas('module_characteristics', [
        'module_id' => $module->id,
        'characteristic_id' => $boolean->id,
        'value_bool' => false,
    ]);
    $this->get($moduleResource->getIndexPageUrl())->assertOk()
        ->assertSee($module->name)->assertDontSee($frame->module->name);
    $this->getJson($moduleResource->getRoute('crud.index'))->assertOk()
        ->assertJsonFragment(['name' => $module->name])->assertJsonMissing(['name' => $frame->module->name]);
    $this->get($moduleResource->getFormPageUrl($frame->module_id))->assertNotFound();
    $this->putJson(route('moonshine.inventory.modules.update', $frame->module), $payload)->assertNotFound();
    $this->putJson($moduleResource->getRoute('crud.update', $module->id), $payload)->assertForbidden();
    $frameResource = app(FrameResource::class);
    $this->get($frameResource->getIndexPageUrl())->assertOk()
        ->assertSee($frame->module->name)->assertDontSee($module->name);
    $this->getJson($frameResource->getRoute('crud.index'))->assertOk()
        ->assertJsonFragment(['module_id' => $frame->module_id])->assertJsonMissing(['module_id' => $module->id]);
});

test('the frame form adds characteristics to the base module and mounts to the frame', function () {
    Module::factory()->create();
    $frame = Frame::factory()->create();
    expect($frame->module_id)->not->toBe($frame->id);
    $characteristic = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $this->actingAs(inventoryAdmin());
    $frameResource = app(FrameResource::class);
    $slotForm = $frameResource->getRoute('has-many.form', $frame->id, [
        'pageUri' => $frameResource->getFormPage()->getUriKey(),
        '_relation' => 'slots',
    ]);

    $this->get($frameResource->getFormPageUrl($frame->id))->assertOk()
        ->assertSee('Добавить характеристику')->assertSee($slotForm);
    $this->put(route('moonshine.inventory.frames.update', $frame), frameFormData() + [
        'characteristics' => [['characteristic_id' => $characteristic->id, 'value' => '45']],
    ])->assertRedirect($frameResource->getFormPageUrl($frame->id));
    $this->assertDatabaseHas('module_characteristics', [
        'module_id' => $frame->module_id,
        'characteristic_id' => $characteristic->id,
        'value_int' => 45,
    ]);

    $slotModal = $this->get($slotForm)->assertOk();
    $slotDocument = HTMLDocument::createFromString($slotModal->getContent(), LIBXML_NOERROR);
    expect($slotDocument->querySelector('input[name="frame_id"]')?->getAttribute('value'))->toBe((string) $frame->id);
    $this->postJson(app(FrameSlotResource::class)->getRoute('crud.store'), [
        'frame_id' => $frame->id,
        'body_zone_id' => BodyZone::factory()->create()->id,
        'attachment_interface_id' => AttachmentInterface::factory()->create()->id,
        'quantity' => 2,
    ])->assertCreated();
    $this->assertDatabaseHas('frame_slots', ['frame_id' => $frame->id, 'quantity' => 2]);
});

test('MoonShine updates and clears the submitted characteristics on a module', function () {
    $module = Module::factory()->create();
    $description = Characteristic::factory()->create(['data_type' => CharacteristicsType::String]);
    $other = Characteristic::factory()->create();
    $module->characteristics()->attach($description->id, ['value_string' => 'Старое значение']);
    $module->characteristics()->attach($other->id);
    $this->actingAs(inventoryAdmin());
    $form = app(ModuleResource::class)->getFormPageUrl($module->id);
    $url = route('moonshine.inventory.modules.update', $module);
    $payload = $module->only(['name', 'price', 'weight_g', 'module_type_id']);

    $this->get($form)->assertOk()->assertSee('Старое значение');
    $this->put($url, $payload + [
        'characteristics_submitted' => '1',
        'characteristics' => [['characteristic_id' => $description->id, 'value' => 'Новое значение']],
    ])->assertRedirect($form);
    $this->assertDatabaseHas('module_characteristics', [
        'module_id' => $module->id,
        'characteristic_id' => $description->id,
        'value_string' => 'Новое значение',
    ]);
    $this->assertDatabaseMissing('module_characteristics', ['module_id' => $module->id, 'characteristic_id' => $other->id]);

    $this->put($url, $payload + ['characteristics_submitted' => '1'])->assertRedirect($form);
    $this->assertDatabaseMissing('module_characteristics', ['module_id' => $module->id]);
});

test('MoonShine rejects invalid or duplicate characteristics without saving the frame or base', function () {
    $characteristic = Characteristic::factory()->create(['name' => 'Длина платформы', 'data_type' => CharacteristicsType::Integer]);
    $this->actingAs(inventoryAdmin());
    $url = route('moonshine.inventory.frames.store');
    $resource = app(FrameResource::class);
    $form = $resource->getFormPageUrl();
    $row = ['characteristic_id' => $characteristic->id, 'value' => '45'];

    $this->from($form)->post($url, frameFormData() + [
        'characteristics' => [array_replace($row, ['value' => '45.5'])],
    ])->assertRedirect($form)->assertSessionHasErrorsIn($resource->getUriKey(), [
        'characteristics.0.value' => 'Некорректное значение характеристики «Длина платформы». Ожидается: Целое число.',
    ]);
    $html = $this->withCookie(config('session.cookie'), session()->getId())
        ->get($form)->assertOk()->assertSee('45.5');
    $document = HTMLDocument::createFromString($html->getContent(), LIBXML_NOERROR);
    expect($document->querySelector('p[role="alert"]')?->textContent)
        ->toBe('Некорректное значение характеристики «Длина платформы». Ожидается: Целое число.');
    $this->postJson($url, frameFormData() + [
        'characteristics' => [$row, $row],
    ])->assertUnprocessable()->assertJsonValidationErrors('characteristics.1.characteristic_id');
    $this->assertDatabaseCount('frames', 0);
    $this->assertDatabaseCount('modules', 0);
});

test('a frame already supporting a saved assembly cannot be narrowed below its assembled mass', function () {
    $frame = Frame::factory()->for(Module::factory()->create(['weight_g' => 1300]))->create([
        'support_type' => FrameSupportType::Passive,
        'max_total_weight_g' => 4500,
    ]);
    $scheme = Scheme::factory()->for($frame)->create();
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['weight_g' => 200]);
    $slot = $frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $scheme->installations()->create(['module_id' => $module->id, 'frame_slot_id' => $slot->id]);

    $this->actingAs(inventoryAdmin())->putJson(route('moonshine.inventory.frames.update', $frame),
        array_replace(frameFormData(), ['max_total_weight_g' => 1400]))
        ->assertUnprocessable()->assertJsonValidationErrors('max_total_weight_g');

    expect($frame->refresh()->max_total_weight_g)->toBe(4500);
});

test('a customer cannot create a frame using the admin form endpoint', function () {
    $this->actingAs(User::factory()->create())->post(route('moonshine.inventory.frames.store'), frameFormData())
        ->assertRedirect(route('home'));

    $this->assertDatabaseCount('frames', 0);
    $this->assertDatabaseCount('modules', 0);
});

test('deleting an unused exoskeleton removes the frame and base together', function () {
    $frame = Frame::factory()->create();
    $frame->module->characteristics()->attach(Characteristic::factory()->create(), ['value_string' => 'demo']);

    $this->actingAs(inventoryAdmin())->deleteJson(app(FrameResource::class)->getRoute('crud.destroy', $frame->id))
        ->assertOk();

    $this->assertModelMissing($frame);
    $this->assertDatabaseMissing('modules', ['id' => $frame->module_id]);
    $this->assertDatabaseMissing('module_characteristics', ['module_id' => $frame->module_id]);
});

test('a frame referenced by a saved assembly cannot be deleted from MoonShine', function () {
    $frame = Frame::factory()->create();
    $scheme = Scheme::factory()->for($frame)->create();

    $this->actingAs(inventoryAdmin())->deleteJson(
        app(FrameResource::class)->getRoute('crud.destroy', $frame->id),
        headers: ['X-Requested-With' => 'XMLHttpRequest'],
    )->assertUnprocessable()->assertJsonValidationErrors('frame');

    $this->assertModelExists($frame);
    $this->assertModelExists($scheme);
});

test('the initial frame schema rejects an unsupported or missing support type', function (?string $value) {
    $frame = Frame::factory()->create();

    expect(fn () => DB::table('frames')->where('id', $frame->id)->update(['support_type' => $value]))
        ->toThrow(QueryException::class);
})->with(['unknown' => 'experimental', 'missing' => null]);
