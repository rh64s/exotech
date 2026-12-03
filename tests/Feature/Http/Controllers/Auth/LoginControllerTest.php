<?php

use App\Models\User;

it('signs in the user with matching email and password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

it('keeps visitors signed out when the credentials do not match', function (bool $emailExists) {
    $email = $emailExists ? User::factory()->create()->email : fake()->safeEmail();

    $response = $this->post(route('login.store'), [
        'login' => $email,
        'password' => 'wrong-password',
    ]);

    $response->assertInvalid(['login' => 'Неверный email/телефон или пароль.']);
    $this->assertGuest();
})->with([
    'wrong password' => true,
    'unknown email' => false,
]);
