<?php

use App\Models\BodyZone;
use App\Models\Frame;
use App\Models\Module;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('staff search and filter the shared scheme list without seeing personal schemes', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $frame = Frame::factory()->create();
    $published = Scheme::factory()->for($frame)->official()->completed()->create(['user_id' => null, 'name' => 'Works on site']);
    $draft = Scheme::factory()->for($frame)->create(['user_id' => null, 'name' => 'Works indoors']);
    Scheme::factory()->for($frame)->create(['name' => 'Works in private']);
    Scheme::factory()->for($frame)->create(['user_id' => null, 'name' => 'Unrelated']);

    $this->get(route('staff.schemes.index'))->assertRedirect(route('login'));
    $this->actingAs($expert)->get(route('staff.schemes.index', ['search' => 'Works']))
        ->assertInertia(fn (Assert $page) => $page->component('StaffSchemes')
            ->has('schemes.data', 2)
            ->where('schemes.data.0.id', $draft->id)
            ->where('schemes.data.1.id', $published->id));
    $this->get(route('staff.schemes.index', ['search' => 'Works', 'status' => 'published']))
        ->assertInertia(fn (Assert $page) => $page->has('schemes.data', 1)->where('schemes.data.0.id', $published->id));
    $this->get(route('staff.schemes.index', ['search' => 'Works', 'status' => 'unpublished']))
        ->assertInertia(fn (Assert $page) => $page->has('schemes.data', 1)->where('schemes.data.0.id', $draft->id));
});

test('administrators and experts can both create and copy shared drafts without a personal quota', function (string $role) {
    config(['app.schemes.max_per_user' => 0]);
    $staff = User::factory()->for(Role::factory()->state(['name' => $role]))->create();
    $template = Scheme::factory()->official()->completed()->create(['user_id' => null]);

    $created = $this->actingAs($staff)->post(route('schemes.store', $template->frame));
    $draft = Scheme::query()->shared()->where('completed', false)->sole();
    $created->assertRedirect(route('schemes.show', $draft));
    $copied = $this->post(route('catalog.builds.copy', $template));
    $copy = Scheme::query()->shared()->whereNotIn('id', [$template->id, $draft->id])->sole();
    $copied->assertRedirect(route('schemes.show', $copy));

    expect(Scheme::query()->shared()->where('official', false)->where('completed', false)->count())->toBe(2);
    expect($staff->schemes()->count())->toBe(0);
})->with(['admin', 'expert']);

test('staff can rename and publish a shared scheme in the existing constructor', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $draft = Scheme::factory()->create(['user_id' => null]);
    $module = Module::factory()->forBodyZone(BodyZone::factory()->create())->create(['weight_g' => 10]);
    $draft->frame->update(['max_total_weight_g' => $draft->frame->module->weight_g + 50]);
    $slot = $draft->frame->slots()->create($module->only('body_zone_id', 'attachment_interface_id') + ['quantity' => 1]);
    $details = route('staff.schemes.update', $draft);

    $this->actingAs($expert)->get(route('schemes.show', $draft))
        ->assertInertia(fn (Assert $page) => $page->component('Constructor')->where('scheme.shared', true));
    $this->post(route('schemes.install', $draft), ['frame_slot_id' => $slot->id, 'module_id' => $module->id])
        ->assertSessionHasNoErrors();
    $this->patch($details, ['name' => ''])->assertSessionHasErrors('name');
    $this->patch($details, ['name' => 'Новая схема', 'description' => 'Описание', 'user_id' => $expert->id, 'official' => true])
        ->assertRedirect(route('schemes.show', $draft));
    $this->assertDatabaseHas('schemes', ['id' => $draft->id, 'name' => 'Новая схема', 'description' => 'Описание', 'user_id' => null, 'official' => false]);
    $this->get(route('catalog.builds.show', $draft))->assertNotFound();

    $this->post(route('staff.schemes.publish', $draft))->assertRedirect(route('schemes.show', $draft));
    $this->get(route('catalog.builds.show', $draft))
        ->assertInertia(fn (Assert $page) => $page->where('build.name', 'Новая схема')
            ->where('build.installations.0.module_id', $module->id));
    $this->delete(route('schemes.reopen', $draft))->assertSessionHasErrors('scheme');
});

test('clients cannot manage shared schemes and staff cannot edit or publish personal schemes', function () {
    $staff = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $client = User::factory()->create();
    $personal = Scheme::factory()->for($client)->create();
    $shared = Scheme::factory()->create(['user_id' => null]);

    $this->actingAs($client)->get(route('staff.schemes.index'))->assertForbidden();
    $this->get(route('schemes.show', $shared))->assertForbidden();
    $this->patch(route('staff.schemes.update', $personal), ['name' => 'Changed'])->assertForbidden();
    $this->post(route('staff.schemes.publish', $shared))->assertForbidden();

    $this->actingAs($staff)->get(route('schemes.show', $personal))->assertForbidden();
    $this->patch(route('staff.schemes.update', $personal), ['name' => 'Changed'])->assertForbidden();
    $this->post(route('staff.schemes.publish', $personal))->assertForbidden();
    $this->assertDatabaseHas('schemes', ['id' => $personal->id, 'name' => $personal->name, 'official' => false]);
});

test('only an administrator can delete a shared scheme from the constructor', function () {
    $expert = User::factory()->for(Role::factory()->state(['name' => 'expert']))->create();
    $admin = User::factory()->for(Role::factory()->state(['name' => 'admin']))->create();
    $scheme = Scheme::factory()->create(['user_id' => null]);

    $this->actingAs($expert)->get(route('schemes.show', $scheme))
        ->assertInertia(fn (Assert $page) => $page->where('canDeleteScheme', false));
    $this->delete(route('schemes.destroy', $scheme))->assertForbidden();

    $this->actingAs($admin)->get(route('schemes.show', $scheme))
        ->assertInertia(fn (Assert $page) => $page->where('canDeleteScheme', true));
    $this->delete(route('schemes.destroy', $scheme))->assertRedirect(route('staff.schemes.index'));

    $this->assertModelMissing($scheme);
});
