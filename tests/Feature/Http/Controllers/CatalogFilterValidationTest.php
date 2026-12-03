<?php

use App\Enums\CharacteristicsType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AttachmentInterface;
use App\Models\BodyZone;
use App\Models\Characteristic;
use App\Models\Frame;
use App\Models\Module;
use App\Models\Scheme;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

it('returns field errors without changing the applied catalog filters', function (array $filters, string $field) {
    $applied = route('catalog.frames', ['min_price' => 100]);

    $this->from($applied)->get(route('catalog.frames', $filters))
        ->assertRedirect($applied)
        ->assertSessionHasErrors([$field]);
})->with([
    'letters in minimum price' => [['min_price' => 'abc', 'max_price' => 100], 'min_price'],
    'negative price' => [['min_price' => '-1'], 'min_price'],
    'reversed price range' => [['min_price' => '200', 'max_price' => '100'], 'max_price'],
    'fractional frame weight' => [['max_weight_g' => '2.5'], 'max_weight_g'],
    'negative weight limit' => [['min_total_weight_g' => '-1'], 'min_total_weight_g'],
    'overlong search' => [['search' => str_repeat('а', 101)], 'search'],
]);

it('returns invalid direct catalog links to the catalog without the invalid query', function () {
    $this->get(route('catalog.frames', ['max_price' => 'abc']))
        ->assertRedirect(route('catalog.frames'))
        ->assertSessionHasErrors('max_price');
});

it('searches and applies a zero maximum price with an empty minimum on the server', function () {
    $matching = Module::factory()->create(['name' => 'Match free', 'price' => 0]);
    $paid = Module::factory()->create(['name' => 'Match paid', 'price' => 200]);
    $other = Module::factory()->create(['name' => 'Different free', 'price' => 0]);
    Frame::factory()->for($matching)->create();
    Frame::factory()->for($paid)->create();
    Frame::factory()->for($other)->create();

    $this->get(route('catalog.frames', ['search' => 'Match', 'min_price' => '', 'max_price' => '0']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/Frames')
            ->where('filters.min_price', null)
            ->where('filters.max_price', 0)
            ->has('items.data', 1)
            ->where('items.data.0.id', $matching->id));
});

it('omits blank module characteristics without dropping zero or false', function () {
    $module = Module::factory()->create();
    $blank = Characteristic::factory()->create(['data_type' => CharacteristicsType::String]);
    $material = Characteristic::factory()->create(['data_type' => CharacteristicsType::String]);
    $range = Characteristic::factory()->create(['data_type' => CharacteristicsType::Integer]);
    $powered = Characteristic::factory()->create(['data_type' => CharacteristicsType::Boolean]);
    $module->characteristics()->attach($blank, ['value_string' => '   ']);
    $module->characteristics()->attach($material, ['value_string' => '  Сталь  ']);
    $module->characteristics()->attach($range, ['value_int' => 0]);
    $module->characteristics()->attach($powered, ['value_bool' => false]);

    $this->get(route('modules.show', $module))
        ->assertInertia(fn (Assert $page) => $page
            ->has('product.characteristics', 3)
            ->where('product.characteristics', fn (Collection $characteristics): bool => $characteristics
                ->pluck('value', 'id')->sortKeys()->all() === [
                    $material->id => 'Сталь',
                    $range->id => '0',
                    $powered->id => 'Нет',
                ]));
});

it('returns the constructor price error to the filter form and accepts a corrected request', function () {
    $scheme = Scheme::factory()->create();
    $bodyZone = BodyZone::factory()->create();
    $interface = AttachmentInterface::factory()->create();
    $slot = $scheme->frame->slots()->create([
        'body_zone_id' => $bodyZone->id,
        'attachment_interface_id' => $interface->id,
        'quantity' => 2,
    ]);
    $matching = Module::factory()->forBodyZone($bodyZone)->for($interface)->create(['price' => 150]);
    Module::factory()->forBodyZone($bodyZone)->for($interface)->create(['price' => 400]);

    $filterUrl = fn (array $prices): string => route('schemes.show', [
        'scheme' => $scheme,
        'active_slot' => $slot->id,
        ...$prices,
    ]);
    $applied = $filterUrl(['max_price' => '500']);
    $headers = [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
        'X-Inertia-Error-Bag' => 'filters',
        'X-Inertia-Partial-Component' => 'Constructor',
        'X-Inertia-Partial-Data' => 'filters,items,flash',
        'X-Inertia-Reset' => 'items',
    ];

    $this->actingAs($scheme->user)->from($applied)
        ->get($filterUrl(['min_price' => 'abc', 'max_price' => '200']), $headers)
        ->assertRedirect($applied)
        ->assertSessionHasErrors('min_price')
        ->assertSessionDoesntHaveErrors('max_price');

    $this->withCookie(config('session.cookie'), session()->getId())
        ->get($applied, $headers)
        ->assertOk()
        ->assertJsonPath('props.filters.max_price', 500)
        ->assertJsonCount(2, 'props.items.data')
        ->assertJsonPath('props.errors.filters.min_price', 'Поле «Минимальная цена» должно быть числом.')
        ->assertJsonMissingPath('props.errors.filters.max_price');

    $this->get($filterUrl(['min_price' => '100', 'max_price' => '200']), $headers)
        ->assertOk()
        ->assertJsonMissingPath('props.errors.filters')
        ->assertJsonPath('props.filters.max_price', 200)
        ->assertJsonPath('scrollProps.items.reset', true)
        ->assertJsonCount(1, 'props.items.data')
        ->assertJsonPath('props.items.data.0.id', $matching->id);
});
