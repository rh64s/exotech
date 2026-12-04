<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

it('sends a reset link that opens the form and lets the user set a new password', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->get(route('password.request'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword'));

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('success');

    $notification = Notification::sent($user, ResetPassword::class)->sole();
    $resetUrl = $notification->toMail($user)->actionUrl;

    $this->get($resetUrl)->assertInertia(fn (Assert $page) => $page
        ->component('auth/ResetPassword')
        ->where('email', $user->email)
        ->where('token', $notification->token));

    $this->from($resetUrl)
        ->post(route('password.update'), [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Пароль успешно изменён.');

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
    expect(Password::tokenExists($user, $notification->token))->toBeFalse();
});

it('does not disclose an unknown email when requesting a reset link', function () {
    Notification::fake();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => fake()->safeEmail()])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('success', 'Если аккаунт с такой почтой существует, мы отправили ссылку для сброса пароля.');

    Notification::assertNothingSent();
});

it('shows errors and keeps the old password when the reset submission is invalid', function (bool $validToken, string $confirmation, string $errorField) {
    $user = User::factory()->create();
    $originalPassword = $user->password;
    $token = $validToken ? Password::createToken($user) : 'invalid-token';
    $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

    $this->from($resetUrl)
        ->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => $confirmation,
        ])
        ->assertRedirect($resetUrl)
        ->assertSessionHasErrors($errorField);

    expect($user->fresh()->password)->toBe($originalPassword);
})->with([
    'invalid token' => [false, 'new-password', 'email'],
    'mismatched confirmation' => [true, 'different-password', 'password'],
]);
