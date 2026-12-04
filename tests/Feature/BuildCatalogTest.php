<?php

use App\Models\BodyZone;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleType;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use App\MoonShine\Resources\Module\ModuleResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('only completed official templates without a personal owner appear publicly', function () {
    $frame = Frame::factory()->create();
    $published = Scheme::factory()->for($frame)->official()->completed()->create(['user_id' => null]);
    $draft = Scheme::factory()->for($frame)->official()->create(['user_id' => null]);
    $private = Scheme::factory()->for($frame)->official()->completed()->create();

    $this->get(route('catalog.builds.index'))->assertInertia(fn (Assert $page) => $page
        ->component('catalog/Builds')->has('items.data', 1)->where('items.data.0.id', $published->id));
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('featuredBuilds', 1)->where('featuredBuilds.0.id', $published->id));
    $this->get(route('catalog.builds.show', $draft))->assertNotFound();
    $this->get(route('catalog.builds.show', $private))->assertNotFound();
    $this->actingAs(User::factory()->create())->post(route('catalog.builds.copy', $private))->assertNotFound();
});

test('server filters on installed parts and total mass and sorts by full price before pagination', function () {
    $type = ModuleType::factory()->create();
    $base = Module::factory()->for($type)->create(['name' => 'Base', 'weight_g' => 1000, 'price' => '100.10']);
    $frame = Frame::factory()->for($base)->create();
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['name' => 'Tool pouch', 'weight_g' => 100, 'price' => '10.15']);
    $slot = $frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 3]);
    $factory = Scheme::factory()->for($frame)->official()->completed()->state(['user_id' => null]);
    $lighter = $factory->count(9)->create();
    $heavier = $factory->create();
    $overweight = $factory->create();
    $factory->create(['name' => 'Tool pouch not included']);
    $otherBase = Module::factory()->create(['weight_g' => 1050, 'price' => '50.00']);
    $otherFrame = Frame::factory()->for($otherBase)->create();
    $otherSlot = $otherFrame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $otherType = $factory->for($otherFrame)->create();
    $part = ['frame_slot_id' => $slot->id, 'module_id' => $module->id];
    foreach ($lighter as $build) {
        $build->installations()->create($part);
    }
    $heavier->installations()->createMany([$part, $part]);
    $overweight->installations()->createMany([$part, $part, $part]);
    $otherType->installations()->create([...$part, 'frame_slot_id' => $otherSlot->id]);
    $query = ['search' => 'Tool pouch', 'type_id' => $type->id, 'module_ids' => [$module->id], 'max_weight_g' => 1200, 'sort' => 'price_desc'];

    $this->get(route('catalog.builds.index', $query))->assertInertia(fn (Assert $page) => $page
        ->missing('types')
        ->missing('filters.type_id')
        ->has('items.data', 9)
        ->where('items.data.0.id', $heavier->id)
        ->where('items.data.0.total_weight_g', 1200)
        ->where('items.data.0.total_price', 120.4)
        ->where('items.data.0.modules.0.quantity', 2)
        ->where('items.next_page_url', route('catalog.builds.index', $query + ['page' => 2])));
    $this->get(route('catalog.builds.index', $query + ['page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 2)
        ->where('items.data.0.id', $lighter->last()->id)
        ->where('items.data.1.id', $otherType->id));
});

test('selecting multiple modules matches any selection and clearing the selection lists all builds', function () {
    $frame = Frame::factory()->create();
    $first = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $second = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $firstSlot = $frame->slots()->create($first->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $secondSlot = $frame->slots()->create($second->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $firstPart = ['frame_slot_id' => $firstSlot->id, 'module_id' => $first->id];
    $secondPart = ['frame_slot_id' => $secondSlot->id, 'module_id' => $second->id];
    $factory = Scheme::factory()->for($frame)->official()->completed()->state(['user_id' => null]);
    $firstOnly = $factory->create(['name' => 'A']);
    $secondOnly = $factory->create(['name' => 'B']);
    $both = $factory->create(['name' => 'C']);
    $neither = $factory->create(['name' => 'D']);
    $firstOnly->installations()->create($firstPart);
    $secondOnly->installations()->create($secondPart);
    $both->installations()->createMany([$firstPart, $secondPart]);

    $this->get(route('catalog.builds.index', ['module_ids' => [$first->id, $second->id]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.module_ids', [$first->id, $second->id])
            ->has('items.data', 3)
            ->where('items.data.0.id', $firstOnly->id)
            ->where('items.data.1.id', $secondOnly->id)
            ->where('items.data.2.id', $both->id));

    $this->get(route('catalog.builds.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.module_ids', [])
            ->has('items.data', 4)
            ->where('items.data.3.id', $neither->id));

    $this->get(route('catalog.builds.index', ['module_id' => $first->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.module_ids', [$first->id])
            ->has('items.data', 2)
            ->where('items.data.0.id', $firstOnly->id)
            ->where('items.data.1.id', $both->id));
});

test('rejects invalid public catalog filters without repeating the invalid query', function () {
    $this->get(route('catalog.builds.index', ['max_weight_g' => -1, 'sort' => 'unsupported']))
        ->assertRedirect(route('catalog.builds.index'))
        ->assertSessionHasErrors(['max_weight_g', 'sort']);
});

test('rejects invalid module selections in the build catalog', function (mixed $selection, string $error) {
    $this->get(route('catalog.builds.index', ['module_ids' => $selection]))
        ->assertRedirect(route('catalog.builds.index'))
        ->assertSessionHasErrors($error);
})->with([
    'a scalar instead of a list' => ['1', 'module_ids'],
    'an unknown module' => [[999999], 'module_ids.0'],
]);

test('a guest sees the installed modules and is sent back to the chosen template after signing in', function () {
    $user = User::factory()->create();
    $template = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['name' => 'Tool pouch']);
    $slot = $template->frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $template->installations()->create(['frame_slot_id' => $slot->id, 'module_id' => $module->id]);

    $this->get(route('catalog.builds.show', $template))->assertInertia(fn (Assert $page) => $page
        ->component('catalog/Build')->where('build.installations.0.name', $module->name)
        ->where('build.frame_module_id', $template->frame->module_id)
        ->where('build.installations.0.module_id', $module->id)
        ->where('build.installations.0.zone', $slot->bodyZone->name));
    $this->get(route('catalog.builds.prepare-copy', $template))->assertRedirect(route('login'));
    $this->followingRedirects()->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
        ->assertInertia(fn (Assert $page) => $page->component('catalog/Build')->where('build.id', $template->id));
    $this->assertDatabaseCount('schemes', 1);
});

test('copying a template preserves every installation without publishing the copy', function () {
    $user = User::factory()->create();
    $template = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $template->frame->module->update(['price' => '100.10']);
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['price' => '10.15']);
    $slot = $template->frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 2]);
    $part = ['frame_slot_id' => $slot->id, 'module_id' => $module->id];
    $template->installations()->createMany([$part, $part]);

    $response = $this->actingAs($user)->post(route('catalog.builds.copy', $template));

    $copy = $user->schemes()->sole();
    $response->assertRedirect(route('schemes.show', $copy));
    expect($copy->frame_id)->toBe($template->frame_id);
    expect($copy->official)->toBeFalse();
    expect($copy->completed)->toBeFalse();
    expect($copy->installations()->where($part)->count())->toBe(2);
    expect($template->installations()->where($part)->count())->toBe(2);
    $this->get(route('schemes.show', $copy))->assertInertia(fn (Assert $page) => $page->where('totalPrice', 120.4));
});

test('copying a template respects the private assembly quota', function () {
    config(['app.schemes.max_per_user' => 1]);
    $user = User::factory()->create();
    Scheme::factory()->for($user)->create();
    $template = Scheme::factory()->official()->completed()->create(['user_id' => null]);
    $this->actingAs($user)->fromRoute('catalog.builds.show', $template)
        ->post(route('catalog.builds.copy', $template))
        ->assertRedirect(route('catalog.builds.show', $template))
        ->assertSessionHasErrors('scheme_limit');
    expect($user->schemes()->count())->toBe(1);
});

test('the frame catalog and compatible module lists apply the requested server ordering', function () {
    $lightBase = Module::factory()->create(['weight_g' => 500]);
    $heavyBase = Module::factory()->create(['weight_g' => 1500]);
    $frame = Frame::factory()->for($lightBase)->create();
    Frame::factory()->for($heavyBase)->create();
    $lighter = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['name' => 'Accessory A', 'weight_g' => 50]);
    $mount = $lighter->only('body_zone_id', 'attachment_interface_id');
    $heavier = Module::factory()->create($mount + ['name' => 'Accessory B', 'weight_g' => 150]);
    Module::factory()->create($mount + ['name' => 'Unrelated', 'weight_g' => 300]);
    $slot = $frame->slots()->create($mount + ['quantity' => 1]);
    $scheme = Scheme::factory()->for($frame)->create();

    $this->get(route('catalog.frames', ['sort' => 'weight_desc']))
        ->assertInertia(fn (Assert $page) => $page->where('items.data.0.id', $heavyBase->id));
    $this->get(route('modules.show', ['module' => $lightBase, 'active_slot' => $slot->id, 'sort' => 'weight_desc', 'search' => 'Accessory']))
        ->assertInertia(fn (Assert $page) => $page->has('compatibleModules.data', 2)
            ->where('compatibleModules.data.0.id', $heavier->id));
    $this->actingAs($scheme->user)->get(route('schemes.show', ['scheme' => $scheme, 'sort' => 'weight_asc']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 3)
            ->where('items.data.0.id', $lighter->id));
});

test('the private list can sort owned assemblies by name instead of date', function () {
    $user = User::factory()->create();
    $first = Scheme::factory()->for($user)->create(['name' => 'Alpha', 'created_at' => now()->subDay()]);
    Scheme::factory()->for($user)->create(['name' => 'Beta']);
    Scheme::factory()->create(['name' => 'Aardvark']);

    $this->actingAs($user)->get(route('schemes.index', ['sort' => 'name']))
        ->assertInertia(fn (Assert $page) => $page->where('sort', 'name')->has('schemes', 2)
            ->where('schemes.0.id', $first->id));
});

test('builds and the constructor get photos from their own frame and installed module records', function () {
    $frameModule = Module::factory()->create(['image_path' => 'modules/frame.png']);
    $frame = Frame::factory()->for($frameModule)->create();
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create([
        'name' => 'Tool pouch',
        'image_path' => 'modules/accessory.webp',
    ]);
    $mount = $module->only('body_zone_id', 'attachment_interface_id');
    $slot = $frame->slots()->create($mount + ['quantity' => 1]);
    $noPhoto = Module::factory()->create($mount + ['name' => 'No photo']);
    $template = Scheme::factory()->for($frame)->official()->completed()->create(['user_id' => null]);
    $personal = Scheme::factory()->for($frame)->create();
    foreach ([$template, $personal] as $scheme) {
        $scheme->installations()->create(['module_id' => $module->id, 'frame_slot_id' => $slot->id]);
    }

    $frameUrl = Storage::disk('public')->url('modules/frame.png');
    $moduleUrl = Storage::disk('public')->url('modules/accessory.webp');
    $this->get(route('catalog.builds.index'))->assertInertia(fn (Assert $page) => $page
        ->where('items.data.0.frame_image_url', $frameUrl)
        ->where('items.data.0.modules.0.image_url', $moduleUrl));
    $this->get(route('catalog.builds.show', $template))->assertInertia(fn (Assert $page) => $page
        ->where('build.frame_image_url', $frameUrl)->where('build.installations.0.image_url', $moduleUrl));
    $this->get(route('catalog.frames'))->assertInertia(fn (Assert $page) => $page->where('items.data.0.image_url', $frameUrl));
    $this->get(route('modules.show', $noPhoto))->assertInertia(fn (Assert $page) => $page->where('product.image_url', null));
    $this->actingAs($personal->user)->get(route('schemes.show', ['scheme' => $personal, 'search' => $module->name]))
        ->assertInertia(fn (Assert $page) => $page->where('frameImageUrl', $frameUrl)
            ->where('slots.0.installed.0.image_url', $moduleUrl)->where('items.data.0.image_url', $moduleUrl));
    $this->get(route('schemes.index'))->assertInertia(fn (Assert $page) => $page->where('schemes.0.frame_image_url', $frameUrl));
});

test('the module form rejects a non-image file and stores a valid photo on the public disk', function () {
    Storage::fake('public');
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $module = Module::factory()->create();
    $url = route('moonshine.inventory.modules.update', $module);
    $data = $module->only('name', 'description', 'price', 'weight_g', 'module_type_id', 'attachment_interface_id', 'body_zone_id');

    $contents = UploadedFile::fake()->createWithContent('invalid.png', 'not an image');
    $invalidPhoto = new UploadedFile($contents->getPathname(), 'invalid.png', test: true);
    $this->actingAs($admin)->put($url, $data + ['image_path' => $invalidPhoto], [
        'Accept' => 'application/json',
    ])->assertUnprocessable()->assertJsonValidationErrors('image_path');
    expect($module->refresh()->image_path)->toBeNull();

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=', true);
    $photo = UploadedFile::fake()->createWithContent('photo.png', $png);
    $this->put($url, $data + ['image_path' => $photo], [
        'Accept' => 'application/json',
    ])->assertRedirect(app(ModuleResource::class)->getFormPageUrl($module->id));
    $path = $module->refresh()->image_path;
    expect($path)->toStartWith('modules/');
    Storage::disk('public')->assertExists($path);

    $this->put($url, $data + ['hidden_image_path' => $path], ['Accept' => 'application/json'])
        ->assertRedirect(app(ModuleResource::class)->getFormPageUrl($module->id));
    expect($module->refresh()->image_path)->toBe($path);

    $this->put($url, $data + ['hidden_image_path' => 'modules/other.png'], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('hidden_image_path');
});
