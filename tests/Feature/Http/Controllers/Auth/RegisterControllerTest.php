<?php

use App\Models\Role;

it('registers and signs in a client', function () {
    $clientRole = Role::factory()->create(['name' => 'client']);
    $email = fake()->safeEmail();

    $response = $this->post(route('register.store'), [
        'name' => 'Иван',
        'surname' => 'Иванов',
        'phone' => '79001234567',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertDatabaseHas('users', ['email' => $email, 'role_id' => $clientRole->id]);
    expect(auth()->user()?->email)->toBe($email);
});
