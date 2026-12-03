<?php

use App\Models\AttachmentInterface;
use App\Models\BodyZone;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleType;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see only accessories compatible with the selected exoskeleton mount', function () {
    $frame = Frame::factory()->create();
    $firstModule = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $matchingModule = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $mount = $matchingModule->only('body_zone_id', 'attachment_interface_id');
    $firstSlot = $frame->slots()->create($firstModule->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $selectedSlot = $frame->slots()->create($mount + ['quantity' => 2]);
    Module::factory()->create(array_replace($mount, ['attachment_interface_id' => AttachmentInterface::factory()]));
    Module::factory()->create(array_replace($mount, ['body_zone_id' => BodyZone::factory()]));
    Module::factory()->hasFrame()->create($mount);

    $initial = $this->get(route('modules.show', $frame->module))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Module')
            ->where('frame.activeSlot', $firstSlot->id)
            ->has('compatibleModules.data', 1)
            ->where('compatibleModules.data.0.id', $firstModule->id));

    $this->get(route('modules.show', ['module' => $frame->module, 'active_slot' => $selectedSlot->id]), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $initial->viewData('page')['version'],
        'X-Inertia-Partial-Component' => 'Module',
        'X-Inertia-Partial-Data' => 'frame,compatibleModules',
        'X-Inertia-Reset' => 'compatibleModules',
    ])->assertOk()
        ->assertJsonPath('props.frame.activeSlot', $selectedSlot->id)
        ->assertJsonPath('scrollProps.compatibleModules.reset', true)
        ->assertJsonCount(1, 'props.compatibleModules.data')
        ->assertJsonPath('props.compatibleModules.data.0.id', $matchingModule->id);
});

test('the preview paginates results without changing the selected mount', function () {
    $frame = Frame::factory()->create();
    $slot = $frame->slots()->create([
        'body_zone_id' => BodyZone::factory()->create()->id,
        'attachment_interface_id' => AttachmentInterface::factory()->create()->id,
        'quantity' => 1,
    ]);
    $modules = Module::factory()->count(13)->create($slot->only('body_zone_id', 'attachment_interface_id') + ['name' => 'Accessory']);
    $url = ['module' => $frame->module, 'active_slot' => $slot->id];

    $this->get(route('modules.show', $url))->assertInertia(fn (Assert $page) => $page
        ->has('compatibleModules.data', 12)
        ->where('compatibleModules.links.next', route('modules.show', $url + ['module_page' => 2])));

    $this->get(route('modules.show', $url + ['module_page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->where('frame.activeSlot', $slot->id)
        ->has('compatibleModules.data', 1)
        ->where('compatibleModules.data.0.id', $modules->last()->id));
});

test('accessory details retain a valid preview mount without an assembly context', function () {
    $frame = Frame::factory()->create();
    $accessory = Module::factory()->forBodyZone(BodyZone::factory()->create())->create();
    $slot = $frame->slots()->create($accessory->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);

    $this->get(route('modules.show', ['module' => $accessory, 'preview_slot' => $slot->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('compatibleModules', null)
            ->where('assemblyContext', null)
            ->where('previewContext.module_id', $frame->module_id)
            ->where('previewContext.slot_id', $slot->id));

    $unrelated = Module::factory()->create();

    $this->get(route('modules.show', ['module' => $unrelated, 'preview_slot' => $slot->id]))
        ->assertNotFound();

    $otherFrame = Frame::factory()->create();

    $this->get(route('modules.show', ['module' => $otherFrame->module, 'active_slot' => $slot->id]))
        ->assertNotFound();
});

test('only the frame relation determines which modules appear as exoskeletons', function () {
    $type = ModuleType::factory()->create(['name' => 'Экзоскелет']);
    $frame = Frame::factory()->for(Module::factory()->for($type))->create();
    $ordinary = Module::factory()->for($type)->create();

    $this->get(route('modules.show', $frame->module))->assertInertia(fn (Assert $page) => $page
        ->where('frame.id', $frame->id)
        ->has('frame.slots', 0)
        ->where('frame.activeSlot', null)
        ->where('compatibleModules', null));

    $this->get(route('modules.show', $ordinary))->assertInertia(fn (Assert $page) => $page
        ->where('frame', null)
        ->where('compatibleModules', null));

    $this->get(route('catalog.frames'))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 1)
        ->where('items.data.0.id', $frame->module_id));
});
