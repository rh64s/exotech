<?php

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleCharacteristic;
use App\Models\ModuleType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the frames catalog sends frame and product IDs without module-only data', function () {
    Module::factory()->create();
    $frame = Frame::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('catalog.frames'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/Frames')
            ->has('items.data', 1)
            ->where('items.data.0.id', $frame->module_id)
            ->where('items.data.0.frame_id', $frame->id)
            ->missing('items.data.0.characteristics')
            ->missing('filters.saved')
            ->missing('filters.body_zones')
        );
});

test('frame filters combine name, price, type, and frame weight', function () {
    $type = ModuleType::factory()->create();
    $makeFrame = fn (array $attributes = []): Frame => Frame::factory()
        ->for(Module::factory()->state($attributes + [
            'name' => 'Knee frame',
            'price' => 500,
            'module_type_id' => $type->id,
            'weight_g' => 2000,
        ]))
        ->create();

    $match = $makeFrame();
    $makeFrame(['name' => 'Hip frame']);
    $makeFrame(['price' => 100]);
    $makeFrame(['price' => 900]);
    $makeFrame(['weight_g' => 2001]);
    $makeFrame(['module_type_id' => ModuleType::factory()->create()->id]);
    Module::factory()->create(['price' => 999, 'name' => 'Knee module']);

    $this->get(route('catalog.frames', [
        'search' => 'knee',
        'types' => [$type->id],
        'min_price' => 200,
        'max_price' => 600,
        'max_weight_g' => 2000,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.frame_id', $match->id)
            ->where('filters.max_weight_g', 2000)
            ->where('price_bounds.min', 100)
            ->where('price_bounds.max', 900)
            ->has('types', 2)
        );
});

test('the frames catalog ignores the old assembly weight limit query parameter', function (int|string $limit) {
    $frame = Frame::factory()->create(['max_total_weight_g' => 14_999]);

    $this->get(route('catalog.frames', ['min_total_weight_g' => $limit]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.frame_id', $frame->id)
            ->missing('filters.min_total_weight_g')
        );
})->with([
    'limit higher than the frame supports' => [15_000],
    'fractional limit' => ['1.5'],
]);

test('the frames catalog rejects invalid filters', function (array $filters, string $field) {
    $this->get(route('catalog.frames', $filters))
        ->assertRedirect()
        ->assertSessionHasErrors($field);
})->with([
    'negative frame weight' => [['max_weight_g' => -1], 'max_weight_g'],
    'inverted price range' => [['min_price' => 200, 'max_price' => 100], 'max_price'],
]);

test('frame pagination keeps the active filters', function () {
    $type = ModuleType::factory()->create();
    $characteristic = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $products = Module::factory()->count(10)->hasFrame()->create([
        'name' => 'Knee frame',
        'module_type_id' => $type->id,
    ]);
    foreach ($products as $product) {
        $product->characteristics()->attach($characteristic, ['value_int' => 5]);
    }
    $option = ModuleCharacteristic::whereBelongsTo($products->first())->sole();
    $query = ['search' => 'knee', 'characteristic_values' => [$option->id]];

    $response = $this->get(route('catalog.frames', $query));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 9)
        ->where('items.links.next', route('catalog.frames', $query + ['page' => 2]))
    );
});

test('the frames catalog offers only frame characteristic values and combines selected filters', function () {
    $products = Module::factory()->hasFrame();
    $lining = Characteristic::factory()->create([
        'name' => 'A lining',
        'data_type' => CharacteristicsType::Boolean,
        'unit' => null,
    ]);
    $material = Characteristic::factory()->create([
        'name' => 'B material',
        'data_type' => CharacteristicsType::String,
        'unit' => null,
    ]);

    [$steel, $aluminium, $plastic, $lined, $expensive] = $products->count(5)->create(['price' => 100]);
    $expensive->update(['price' => 300]);
    $steelValue = ModuleCharacteristic::create([
        'module_id' => $steel->id, 'characteristic_id' => $material->id, 'value_string' => 'Steel',
    ]);
    $noLining = ModuleCharacteristic::create([
        'module_id' => $steel->id, 'characteristic_id' => $lining->id, 'value_bool' => false,
    ]);
    $aluminiumValue = ModuleCharacteristic::create([
        'module_id' => $aluminium->id, 'characteristic_id' => $material->id, 'value_string' => 'Aluminium',
    ]);
    $aluminium->characteristics()->attach($lining, ['value_bool' => false]);
    $plastic->characteristics()->attach($material, ['value_string' => 'Plastic']);
    $plastic->characteristics()->attach($lining, ['value_bool' => false]);
    $lined->characteristics()->attach($material, ['value_string' => 'Steel']);
    $lined->characteristics()->attach($lining, ['value_bool' => true]);
    $expensive->characteristics()->attach($material, ['value_string' => 'Steel']);
    $expensive->characteristics()->attach($lining, ['value_bool' => false]);
    Module::factory()->create()->characteristics()->attach($material, ['value_string' => 'Carbon']);
    $steelCopy = $products->create(['price' => 100]);
    $steelCopy->characteristics()->attach($material, ['value_string' => 'Steel']);
    $steelCopy->characteristics()->attach($lining, ['value_bool' => false]);

    $this->get(route('catalog.frames', [
        'characteristic_values' => [$steelValue->id, $aluminiumValue->id, $noLining->id],
        'max_price' => 200,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 3)
            ->where('items.data.0.id', $steel->id)
            ->where('items.data.1.id', $aluminium->id)
            ->where('items.data.2.id', $steelCopy->id)
            ->where('characteristic_options.0.values.0.label', 'Нет')
            ->where('characteristic_options.0.values.1.label', 'Да')
            ->has('characteristic_options.1.values', 3)
            ->where('characteristic_options.1.values.0.label', 'Aluminium')
            ->where('characteristic_options.1.values.1.label', 'Plastic')
            ->where('characteristic_options.1.values.2.label', 'Steel')
        );
});

test('characteristic options from another catalog cannot be used as filters', function () {
    $characteristic = Characteristic::factory()->create(['data_type' => CharacteristicsType::Float]);
    $module = Module::factory()->create();
    $frame = Frame::factory()->create();
    $module->characteristics()->attach($characteristic, ['value_float' => 0.125]);
    $frame->module->characteristics()->attach($characteristic, ['value_float' => 0.125]);
    $moduleOption = ModuleCharacteristic::whereBelongsTo($module)->sole();

    $this->get(route('catalog.frames', ['characteristic_values' => [$moduleOption->id]]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 0)
            ->where('characteristic_options.0.values.0.label', '0.125')
        );
});
