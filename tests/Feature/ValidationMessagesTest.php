<?php

use App\Models\Chat;
use App\Models\Role;
use App\Models\Scheme;
use App\Models\User;

it('returns Russian messages and a Russian summary for several registration errors', function () {
    $this->postJson(route('register.store'))
        ->assertUnprocessable()
        ->assertJsonPath('errors.password.0', 'Поле «Пароль» обязательно для заполнения.')
        ->assertJsonPath('message', 'Укажите фамилию. (и ещё 4 ошибки)');
});

it('returns Russian messages for invalid sign-in fields', function () {
    $this->post(route('login.store'), ['remember' => 'нет'])
        ->assertSessionHasErrors([
            'login' => 'Укажите почту.',
            'remember' => 'Поле «Запомнить меня» должно содержать логическое значение.',
        ]);
});

it('uses a Russian field name for an invalid catalog filter item', function () {
    $this->getJson(route('catalog.frames', ['types' => ['abc']]))
        ->assertUnprocessable()
        ->assertJsonPath('errors', [
            'types.0' => ['Поле «Тип модуля» должно быть целым числом.'],
        ]);
});

it('returns Russian validation errors for profile forms', function (string $method, string $routeName, string $field, string $message) {
    $user = User::factory()->create();

    $this->actingAs($user)->json($method, route($routeName))
        ->assertUnprocessable()
        ->assertJsonPath("errors.$field.0", $message);
})->with([
    'profile' => ['PUT', 'profile.update', 'surname', 'Поле «Фамилия» обязательно для заполнения.'],
    'password' => ['PUT', 'profile.password.update', 'current_password', 'Поле «Текущий пароль» обязательно для заполнения.'],
    'avatar' => ['POST', 'profile.avatar.update', 'avatar', 'Поле «Аватар» обязательно для заполнения.'],
]);

it('returns Russian validation errors for support chat requests', function (string $method, string $routeName, array $parameters, string $field, string $message) {
    $client = User::factory()->for(Role::firstOrCreate(['name' => 'client']))->create();
    $chat = Chat::factory()->forClient($client)->create();
    $parameters = $routeName === 'chats.create' ? $parameters : ['chat' => $chat, ...$parameters];

    $this->actingAs($client)->json($method, route($routeName, $parameters))
        ->assertUnprocessable()
        ->assertJsonPath("errors.$field.0", $message);
})->with([
    'new ticket' => ['POST', 'chats.create', [], 'subject', 'Поле «Тема обращения» обязательно для заполнения.'],
    'new message' => ['POST', 'chats.store', [], 'content', 'Поле «Текст сообщения» обязательно для заполнения.'],
    'pagination' => ['GET', 'chats.messages', ['before' => 1, 'after' => 2], 'before', 'Поля «До сообщения» и «После сообщения» нельзя указывать одновременно.'],
]);

it('returns Russian validation errors for missing installation parameters', function () {
    $scheme = Scheme::factory()->create();

    $this->actingAs($scheme->user)->postJson(route('schemes.install', $scheme))
        ->assertUnprocessable()
        ->assertJsonPath('errors.frame_slot_id.0', 'Поле «Крепление» обязательно для заполнения.')
        ->assertJsonPath('message', 'Поле «Модуль» обязательно для заполнения. (и ещё 1 ошибка)');
});
