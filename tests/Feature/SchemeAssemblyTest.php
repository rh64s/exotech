<?php

use App\Enums\CharacteristicsType;
use App\Enums\FrameSupportType;
use App\Models\BodyZone;
use App\Models\Characteristic;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleCharacteristic;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs($this->owner = User::factory()->create());
    $this->module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['weight_g' => 100]);
    $this->frame = Frame::factory()->create();
    $this->slot = $this->frame->slots()->create($this->module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 2]);
    $this->post(route('schemes.store', $this->frame))->assertRedirect();
    $this->scheme = Scheme::whereBelongsTo($this->owner)->sole();
    $this->payload = ['module_id' => $this->module->id, 'frame_slot_id' => $this->slot->id];
});

test('an owner can fill a slot and remove just one copy', function () {
    $url = route('schemes.install', $this->scheme);
    $this->frame->update(['max_total_weight_g' => $this->frame->module->weight_g + 200]);
    $this->post($url, $this->payload)->assertSessionHasNoErrors();
    $this->post($url, $this->payload)->assertSessionHasNoErrors();
    $this->post($url, $this->payload)->assertSessionHasErrors('frame_slot_id');
    $this->get(route('schemes.show', $this->scheme))->assertInertia(fn (Assert $page) => $page
        ->component('Constructor')->has('slots.0.installed', 2)->where('totalWeight', $this->frame->max_total_weight_g));
    $ids = $this->scheme->installations()->orderBy('id')->pluck('id');
    $this->delete(route('schemes.remove', [$this->scheme, $ids->first()]))->assertRedirect();
    expect($this->scheme->installations()->sole()->id)->toBe($ids->last());
    $this->post($url, $this->payload)->assertSessionHasNoErrors();
});

test('installation rejects incompatible equipment and overweight assemblies', function (string $reason) {
    $payload = $this->payload;
    match ($reason) {
        'frame' => $this->module->frame()->create(['max_total_weight_g' => 1000, 'support_type' => FrameSupportType::Passive]),
        'zone' => $this->module->update(['body_zone_id' => null]),
        'interface' => $this->module->update(['attachment_interface_id' => null]),
        'other slot' => $payload['frame_slot_id'] = Frame::factory()->create()->slots()->create($this->slot->only('quantity', 'body_zone_id', 'attachment_interface_id'))->id,
        'weight' => $this->frame->update(['max_total_weight_g' => $this->frame->module->weight_g + 99]),
    };
    $this->post(route('schemes.install', $this->scheme), $payload)->assertSessionHasErrors('module_id');
    expect($this->scheme->installations()->count())->toBe(0);
})->with(['frame', 'zone', 'interface', 'other slot', 'weight']);

test('a second installation is rejected if the first leaves too little weight capacity', function () {
    $this->frame->update(['max_total_weight_g' => $this->frame->module->weight_g + 100]);
    $url = route('schemes.install', $this->scheme);
    $this->post($url, $this->payload)->assertSessionHasNoErrors();

    $response = $this->post($url, $this->payload);

    $response->assertSessionHasErrors(['module_id' => 'Превышена допустимая масса сборки.']);
    $this->assertDatabaseCount('scheme_modules', 1);
});

test('the constructor sorts by name by default without hiding overweight modules', function () {
    $this->frame->update(['max_total_weight_g' => $this->frame->module->weight_g + 100]);
    $this->module->update(['name' => 'Zeta']);
    $overweight = Module::factory()->create($this->slot->only('body_zone_id', 'attachment_interface_id') + [
        'name' => 'Alpha',
        'weight_g' => 101,
    ]);

    $response = $this->get(route('schemes.show', $this->scheme));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.sort', 'name')
        ->has('items.data', 2)
        ->where('items.data.0.id', $overweight->id)
        ->where('items.data.1.id', $this->module->id));
});

test('compatible modules can be installed directly from the constructor', function () {
    $this->get(route('schemes.show', $this->scheme))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.id', $this->module->id));

    $this->post(route('schemes.install', $this->scheme), $this->payload)->assertSessionHasNoErrors();
    expect($this->scheme->installations()->count())->toBe(1);
});

test('the constructor filters characteristic options using their stored types', function () {
    $power = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $material = Characteristic::factory()->create(['data_type' => CharacteristicsType::String]);
    $insulated = Characteristic::factory()->create(['data_type' => CharacteristicsType::Boolean]);
    $compatible = $this->slot->only('body_zone_id', 'attachment_interface_id');
    $correct = $this->module;
    $tooPowerful = Module::factory()->create($compatible);
    $wrongMaterial = Module::factory()->create($compatible);
    $alternative = Module::factory()->create($compatible);

    foreach ([
        [$correct, 20, 'Титан', false],
        [$tooPowerful, 120, 'Титан', false],
        [$wrongMaterial, 20, 'Сталь', false],
        [$alternative, 30, 'Титан', true],
    ] as [$module, $watts, $metal, $isInsulated]) {
        $module->characteristics()->syncWithoutDetaching([
            $power->id => ['value_int' => $watts],
            $material->id => ['value_string' => $metal],
            $insulated->id => ['value_bool' => $isInsulated],
        ]);
    }

    $url = fn (array $query): string => route('schemes.show', ['scheme' => $this->scheme, ...$query]);
    $options = ModuleCharacteristic::query()->where('module_id', $correct->id)->pluck('id', 'characteristic_id');
    $alternativePower = ModuleCharacteristic::where('module_id', $alternative->id)->where('characteristic_id', $power->id)->sole();

    $this->get($url(['characteristic_values' => [$options[$power->id], $alternativePower->id, $options[$material->id]]]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 2)
            ->has('facets.characteristics', 3));

    $this->get($url(['characteristic_values' => [$options[$power->id], $alternativePower->id, $options[$material->id], $options[$insulated->id]]]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.id', $correct->id));

    $this->get($url(['search' => 'итан']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 3));
});

test('constructor search is exact for numeric characteristics and scoped to the selected slot', function () {
    $power = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $length = Characteristic::factory()->create(['data_type' => CharacteristicsType::Float]);
    $compatible = $this->slot->only('body_zone_id', 'attachment_interface_id');
    $incompatible = Module::factory()->create(['body_zone_id' => BodyZone::factory()]);
    $tooPowerful = Module::factory()->create($compatible);

    $this->module->characteristics()->syncWithoutDetaching([
        $power->id => ['value_int' => 20],
        $length->id => ['value_float' => 2.5],
    ]);
    $tooPowerful->characteristics()->attach($power, ['value_int' => 120]);
    $incompatible->characteristics()->attach($power, ['value_int' => 20]);

    foreach (['20', '2.5'] as $term) {
        $this->get(route('schemes.show', ['scheme' => $this->scheme, 'search' => $term]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.id', $this->module->id));
    }
});

test('the constructor paginates only modules for the selected slot in a stable order', function () {
    $this->module->update(['name' => 'Original', 'price' => 100]);
    Module::factory()->count(12)->create($this->slot->only('body_zone_id', 'attachment_interface_id') + [
        'name' => 'Alternate',
        'price' => 100,
    ]);
    $otherModule = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $otherSlot = $this->frame->slots()->create($otherModule->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $url = fn (array $query): string => route('schemes.show', ['scheme' => $this->scheme, ...$query]);

    $this->get($url(['sort' => 'price_asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('slots', 2)
            ->has('items.data', 12)
            ->where('items.data.0.id', $this->module->id));

    $this->get($url(['sort' => 'price_asc', 'module_page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.name', 'Alternate'));

    $this->get($url(['active_slot' => $otherSlot->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.active_slot', $otherSlot->id)
            ->has('items.data', 1)
            ->where('items.data.0.id', $otherModule->id));
});

test('a module cannot store two values for the same characteristic', function () {
    $characteristic = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $this->module->characteristics()->attach($characteristic, ['value_int' => 20]);

    expect(fn () => $this->module->characteristics()->attach($characteristic, ['value_int' => 30]))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('module details keep the selected scheme, slot, and constructor filters', function () {
    $this->get(route('modules.show', [
        'module' => $this->module->id,
        'scheme_id' => $this->scheme->id,
        'slot_id' => $this->slot->id,
        'search' => 'support',
        'types' => [$this->module->module_type_id],
        'sort' => 'price_desc',
    ]))->assertInertia(fn (Assert $page) => $page
        ->component('Module')
        ->where('assemblyContext.scheme_id', $this->scheme->id)
        ->where('assemblyContext.slot_id', $this->slot->id)
        ->where('assemblyContext.zone', $this->slot->bodyZone->name)
        ->where('assemblyContext.can_add', true)
        ->where('assemblyContext.filters.search', 'support')
        ->where('assemblyContext.filters.types.0', $this->module->module_type_id)
        ->where('assemblyContext.filters.sort', 'price_desc'));
});

test('module details count installations only in the selected slot', function () {
    $this->slot->update(['quantity' => 1]);
    $otherModule = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $otherSlot = $this->frame->slots()->create($otherModule->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $this->scheme->installations()->create(['module_id' => $otherModule->id, 'frame_slot_id' => $otherSlot->id]);
    $this->frame->update(['max_total_weight_g' => $this->frame->module->weight_g + $otherModule->weight_g + $this->module->weight_g]);
    $url = route('modules.show', [
        'module' => $this->module,
        'scheme_id' => $this->scheme->id,
        'slot_id' => $this->slot->id,
    ]);

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('assemblyContext.can_add', true)
        ->where('assemblyContext.reason', null));

    $this->scheme->installations()->create($this->payload);

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('assemblyContext.can_add', false)
        ->where('assemblyContext.reason', 'На этом креплении больше нет свободных мест.'));
});

test('module details reject a slot from a different exoskeleton', function () {
    $otherFrame = Frame::factory()->create();
    $otherSlot = $otherFrame->slots()->create($this->slot->only('body_zone_id', 'attachment_interface_id', 'quantity'));

    $this->get(route('modules.show', [
        'module' => $this->module,
        'scheme_id' => $this->scheme->id,
        'slot_id' => $otherSlot->id,
    ]))->assertNotFound();
});

test('adding a module from its details returns to the same filtered constructor slot', function () {
    $query = [
        'search' => 'support',
        'types' => [$this->module->module_type_id],
        'sort' => 'price_desc',
    ];

    $response = $this->post(route('schemes.install', [
        'scheme' => $this->scheme->id,
        ...$query,
    ]), $this->payload)->assertSessionHas('success', 'Модуль добавлен в сборку.');

    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $redirectQuery);

    expect(parse_url($response->headers->get('Location'), PHP_URL_PATH))
        ->toBe(route('schemes.show', $this->scheme, absolute: false))
        ->and($redirectQuery)->toMatchArray([
            'search' => 'support',
            'types' => [$this->module->module_type_id],
            'sort' => 'price_desc',
            'active_slot' => (string) $this->slot->id,
        ]);
});

test('adding from the constructor refreshes installed modules and weight in the partial response', function () {
    $constructor = route('schemes.show', [
        'scheme' => $this->scheme,
        'active_slot' => $this->slot->id,
    ]);
    $version = $this->get($constructor)->viewData('page')['version'];

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'Constructor',
        'X-Inertia-Partial-Data' => 'slots,totalWeight,flash,filters,items',
        'X-Inertia-Reset' => 'items',
    ])->followingRedirects()
        ->post(route('schemes.install', $this->scheme), $this->payload)
        ->assertOk()
        ->assertJsonCount(1, 'props.slots.0.installed')
        ->assertJsonPath('props.slots.0.installed.0.name', $this->module->name)
        ->assertJsonPath('props.totalWeight', $this->frame->module->weight_g + $this->module->weight_g)
        ->assertJsonPath('props.flash.success', 'Модуль добавлен в сборку.')
        ->assertJsonPath('scrollProps.items.reset', true);
});

test('the removed standalone module catalog is no longer routable', function () {
    $this->get('/catalog/modules')->assertNotFound();
});

test('the scheme list is private and deleting a scheme frees its quota', function () {
    config(['app.schemes.max_per_user' => 1]);
    $other = Scheme::factory()->create();
    $this->delete(route('schemes.destroy', $other))->assertForbidden();
    $this->get(route('schemes.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Schemes')
        ->has('schemes', 1)
        ->where('schemes.0.id', $this->scheme->id)
        ->where('schemes.0.frame_name', $this->frame->module->name));
    $this->post(route('schemes.store', $this->frame))->assertSessionHasErrors('scheme_limit');
    $this->delete(route('schemes.destroy', $this->scheme))->assertRedirect(route('schemes.index'));
    $this->post(route('schemes.store', $this->frame))->assertSessionHasNoErrors();
});

test('installations cannot be changed through another scheme or by another owner', function () {
    $this->post(route('schemes.install', $this->scheme), $this->payload)->assertSessionHasNoErrors();
    $installation = $this->scheme->installations()->sole();
    $other = Scheme::factory()->for($this->owner)->create();
    $this->delete(route('schemes.remove', [$other, $installation]))->assertNotFound();
    $this->actingAs(User::factory()->create());
    $this->post(route('schemes.install', $this->scheme), $this->payload)->assertForbidden();
    $this->delete(route('schemes.remove', [$this->scheme, $installation]))->assertForbidden();
    $this->get(route('schemes.show', $this->scheme))->assertForbidden();
});
