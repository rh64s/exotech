<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('profile is only available to authenticated users and shows the signed in users data', function () {
    $this->get(route('profile.show'))->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Profile')
            ->where('user.email', $user->email)
            ->where('user.name', $user->name)
            ->where('user.avatar_url', null));
});

test('users can update their public profile data without changing protected fields', function () {
    $user = User::factory()->create();
    $originalPassword = $user->password;

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'surname' => 'Новая фамилия',
            'name' => 'Новое имя',
            'patronymic' => 'Новое отчество',
            'phone' => '79001234567',
            'email' => $user->email,
            'role_id' => 999,
            'blocked' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($user->fresh()->only(['surname', 'name', 'patronymic', 'phone', 'email', 'role_id', 'blocked', 'password']))
        ->toMatchArray([
            'surname' => 'Новая фамилия',
            'name' => 'Новое имя',
            'patronymic' => 'Новое отчество',
            'phone' => '79001234567',
            'email' => $user->email,
            'role_id' => $user->role_id,
            'blocked' => false,
            'password' => $originalPassword,
        ]);
});

test('profile update rejects an email address already used by another account', function () {
    $user = User::factory()->create();
    $anotherUser = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'surname' => $user->surname,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $anotherUser->email,
        ])
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe($user->email);
});

test('users can upload a valid avatar to their own public storage path', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->createWithContent(
                'portrait.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII='),
            ),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($user->fresh()->avatar_path)->toBe("avatars/{$user->id}.png");
    Storage::disk('public')->assertExists("avatars/{$user->id}.png");
});

test('avatar uploads reject unsupported formats, files over 2 MB, and images larger than 500 pixels', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII=');
    $oversizedPng = substr($png, 0, 16).pack('N', 501).pack('N', 500).substr($png, 24);

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->createWithContent('too-large.png', $oversizedPng),
    ])->assertSessionHasErrors('avatar');

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->create('avatar.gif', 100, 'image/gif'),
    ])->assertSessionHasErrors('avatar');

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->create('avatar.jpg', 2049, 'image/jpeg'),
    ])->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar_path)->toBeNull();
});

test('password changes require the current password and save only a confirmed new password', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('profile.password.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/ChangePassword'));

    $this->put(route('profile.password.update'), [
        'current_password' => 'wrong-password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasErrors('current_password');

    $this->put(route('profile.password.update'), [
        'current_password' => 'password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect(Hash::check('new-secure-password', $user->fresh()->password))->toBeTrue();
});
