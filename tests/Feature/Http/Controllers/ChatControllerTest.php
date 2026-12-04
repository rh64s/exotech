<?php

use App\Models\Chat;
use App\Models\Message;
use App\Models\Role;
use App\Models\User;
use App\MoonShine\Resources\Chat\ChatResource;
use App\Notifications\SupportReplied;
use Database\Seeders\AdminSeeder;
use Database\Seeders\Faker\ChatSeeder as FakerChatSeeder;
use Database\Seeders\Faker\RoleSeeder as FakerRoleSeeder;
use Database\Seeders\Faker\UserSeeder as FakerUserSeeder;
use Database\Seeders\MoreRealistic\ChatSeeder as RealisticChatSeeder;
use Database\Seeders\MoreRealistic\RoleSeeder as RealisticRoleSeeder;
use Database\Seeders\MoreRealistic\UserSeeder as RealisticUserSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function createChatUser(string $role = 'client'): User
{
    return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
}

it('lists only the authenticated user’s chats with their last message', function () {
    $user = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();
    $last = Message::factory()->for($chat)->for($user)->create();
    Chat::factory()->create();

    $this->actingAs($user)->get(route('chats.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('chat/Chats')
        ->has('chats', 1)
        ->where('chats.0.id', $chat->id)
        ->where('chats.0.last_message.id', $last->id));

    $this->get(route('chats.show', $chat))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('chat/Chat')
        ->where('chat.id', $chat->id));
});

it('returns 401 to a guest polling the support pages', function () {
    $this->getJson(route('chats.updates'))->assertUnauthorized();
});

it('puts waiting tickets first for staff on the page and in poll updates', function () {
    $staff = createChatUser('expert');
    $client = createChatUser();
    $waiting = Chat::factory()->forClient($client)->create();
    $answered = Chat::factory()->forClient($client)->create();
    Message::factory()->for($waiting)->for($client)->create();
    Message::factory()->for($answered)->for($staff)->create();

    $this->actingAs($staff)->get(route('chats.index'))->assertInertia(fn (Assert $page) => $page
        ->where('chats.0.id', $waiting->id)
        ->where('chats.1.id', $answered->id));

    $this->getJson(route('chats.updates'))->assertOk()
        ->assertJsonPath('chats.0.id', $waiting->id)
        ->assertJsonPath('chats.1.id', $answered->id);
});

it('returns 404 to a non-member for each private chat action even with invalid input', function (string $method, string $route, array $query = []) {
    $user = createChatUser();
    $chat = Chat::factory()->create();

    $this->actingAs($user)->json($method, route($route, ['chat' => $chat, ...$query]))->assertNotFound();
})->with([
    'page' => ['GET', 'chats.show'],
    'history' => ['GET', 'chats.messages', ['before' => 0]],
    'send' => ['POST', 'chats.store'],
    'polling' => ['GET', 'chats.message-updates', ['after' => 0]],
]);

it('paginates older and newer messages without including other chats', function () {
    $user = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();
    $first = Message::factory()->for($chat)->for($user)->create();
    $remaining = Message::factory()->for($chat)->for($user)->count(30)->create();
    Message::factory()->withoutUser()->create();

    $this->actingAs($user)->getJson(route('chats.messages', $chat))
        ->assertOk()
        ->assertJsonCount(30, 'messages')
        ->assertJsonPath('messages.0.id', $remaining->first()->id)
        ->assertJsonPath('messages.29.id', $remaining->last()->id)
        ->assertJsonPath('has_more', true);

    $this->getJson(route('chats.messages', ['chat' => $chat, 'before' => $remaining->first()->id]))
        ->assertOk()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.id', $first->id)
        ->assertJsonPath('has_more', false);

    $this->getJson(route('chats.messages', ['chat' => $chat, 'after' => $remaining->get(28)->id]))
        ->assertOk()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.id', $remaining->last()->id)
        ->assertJsonPath('has_more', false);
});

it('saves a message as the authenticated member regardless of the supplied author', function () {
    $user = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();
    $content = 'Новое сообщение';

    $this->actingAs($user)->postJson(route('chats.store', $chat), ['content' => $content, 'user_id' => $user->id + 1])
        ->assertCreated()
        ->assertJsonPath('is_mine', true)
        ->assertJsonPath('content', $content);

    $this->assertDatabaseHas('messages', ['chat_id' => $chat->id, 'user_id' => $user->id, 'content' => $content]);
});

it('returns 422 for invalid message content', function (mixed $content) {
    $user = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();

    $this->actingAs($user)->postJson(route('chats.store', $chat), ['content' => $content])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('content');

    $this->assertDatabaseEmpty('messages');
})->with([
    'blank' => '   ',
    'not a string' => 42,
    'too long' => str_repeat('а', 4001),
]);

it('returns 403 for sending to a closed chat', function () {
    $user = createChatUser();
    $chat = Chat::factory()->inactive()->forClient($user)->create();

    $this->actingAs($user)->postJson(route('chats.store', $chat), ['content' => 'Новое сообщение'])
        ->assertForbidden();

    $this->assertDatabaseEmpty('messages');
});

it('shows a support answer in the client poll without revealing other tickets', function () {
    $client = createChatUser();
    $expert = createChatUser('expert');
    $chat = Chat::factory()->forClient($client)->create(['assigned_to_user_id' => $expert->id]);
    Message::factory()->for($chat)->for($client)->create();
    $reply = Message::factory()->for($chat)->for($expert)->create();
    Chat::factory()->forClient(createChatUser())->create();

    $this->actingAs($client)->getJson(route('chats.updates'))
        ->assertOk()->assertJsonCount(1, 'chats')
        ->assertJsonPath('chats.0.id', $chat->id)
        ->assertJsonPath('chats.0.status', 'answered')
        ->assertJsonPath('chats.0.last_message.id', $reply->id);
});

it('returns only new messages in the conversation poll and keeps the answer status after viewing', function () {
    $client = createChatUser();
    $admin = createChatUser('admin');
    $chat = Chat::factory()->forClient($client)->create(['assigned_to_user_id' => $admin->id]);
    $first = Message::factory()->for($chat)->for($client)->create();
    $reply = Message::factory()->for($chat)->for($admin)->create();
    $this->actingAs($client);

    $this->getJson(route('chats.message-updates', ['chat' => $chat, 'after' => $first->id]))
        ->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.id', $reply->id)
        ->assertJsonPath('chat.status', 'answered');
    $this->getJson(route('chats.message-updates', ['chat' => $chat, 'after' => $reply->id]))
        ->assertOk()->assertJsonCount(0, 'messages')->assertJsonPath('chat.status', 'answered');
});

it('returns 422 when a conversation poll mixes older and newer cursors', function () {
    $user = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();

    $this->actingAs($user)->getJson(route('chats.message-updates', ['chat' => $chat, 'after' => 1, 'before' => 2]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('before');
});

it('returns 429 after three checks in five minutes and limits each user separately', function () {
    $user = createChatUser();
    $otherUser = createChatUser();
    $chat = Chat::factory()->forClient($user)->create();
    $this->freezeTime();
    $this->actingAs($user);

    $this->getJson(route('chats.updates'))->assertOk();
    $this->getJson(route('chats.message-updates', $chat))->assertOk();
    $this->getJson(route('chats.updates'))->assertOk();
    $this->getJson(route('chats.message-updates', $chat))->assertTooManyRequests()->assertHeader('Retry-After', '300');
    $this->getJson(route('chats.messages', $chat))->assertOk();
    $this->actingAs($otherUser)->getJson(route('chats.updates'))->assertOk();

    $this->travel(5)->minutes();
    $this->actingAs($user)->getJson(route('chats.updates'))->assertOk();
});

it('creates an unassigned ticket and its first message for the client', function () {
    $client = createChatUser();
    $expert = createChatUser('expert');

    $response = $this->actingAs($client)->post(route('chats.create'), [
        'subject' => 'Не работает каркас',
        'content' => 'Как оформить возврат?',
        'assigned_to_user_id' => $expert->id,
    ]);

    $ticket = Chat::sole();
    $response->assertRedirectToRoute('chats.show', $ticket);
    expect($ticket->client_id)->toBe($client->id);
    expect($ticket->assigned_to_user_id)->toBeNull();
    $this->assertDatabaseHas('messages', ['chat_id' => $ticket->id, 'user_id' => $client->id, 'content' => 'Как оформить возврат?']);
});

it('requires both the subject and the first message', function () {
    $this->actingAs(createChatUser())->postJson(route('chats.create'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['subject', 'content']);

    $this->assertDatabaseEmpty('chats');
    $this->assertDatabaseEmpty('messages');
});

it('returns 403 when support staff try to create a client ticket', function (string $role) {
    $this->actingAs(createChatUser($role))->postJson(route('chats.create'), [
        'subject' => 'Тема',
        'content' => 'Вопрос',
    ])->assertForbidden();
})->with(['expert', 'admin']);

it('shows the shared queue to support staff without automatically claiming a ticket', function (string $role) {
    $staff = createChatUser($role);
    $client = createChatUser();
    $ticket = Chat::factory()->forClient($client)->create();
    $question = Message::factory()->for($ticket)->for($client)->create();

    $this->actingAs($staff)->get(route('chats.index'))->assertInertia(fn (Assert $page) => $page
        ->where('isStaff', true)
        ->where('chats.0.id', $ticket->id)
        ->where('chats.0.status', 'waiting'));
    $this->getJson(route('chats.messages', $ticket))->assertOk()
        ->assertJsonPath('messages.0.id', $question->id)
        ->assertJsonPath('chat.can_claim', true)
        ->assertJsonPath('chat.can_reply', false);
    $this->getJson(route('chats.updates'))->assertJsonPath('chats.0.status', 'waiting');
    expect($ticket->fresh()->assigned_to_user_id)->toBeNull();
})->with(['expert', 'admin']);

it('requires an explicit claim, rejects a second claim, and allows only the assignee to reply', function () {
    Notification::fake();
    $client = createChatUser();
    $expert = createChatUser('expert');
    $admin = createChatUser('admin');
    $ticket = Chat::factory()->forClient($client)->create();
    Message::factory()->for($ticket)->for($client)->create();
    $reply = ['content' => 'Поможем с возвратом.'];

    $this->actingAs($client)->postJson(route('chats.claim', $ticket))->assertForbidden();
    $this->actingAs($expert)->postJson(route('chats.store', $ticket), $reply)->assertForbidden();
    $this->postJson(route('chats.claim', $ticket), ['assigned_to_user_id' => $admin->id])->assertOk()
        ->assertJsonPath('assignee_name', "{$expert->surname} {$expert->name}")
        ->assertJsonPath('status', 'waiting')
        ->assertJsonPath('can_reply', true);

    $this->actingAs($admin)->postJson(route('chats.claim', $ticket))->assertConflict();
    $this->deleteJson(route('chats.release', $ticket))->assertConflict();
    $this->postJson(route('chats.store', $ticket), $reply)->assertForbidden();

    $this->actingAs($expert)->postJson(route('chats.store', $ticket), $reply)->assertCreated();
    $this->getJson(route('chats.messages', $ticket))->assertJsonPath('chat.status', 'answered');
    $this->assertDatabaseHas('chats', ['id' => $ticket->id, 'assigned_to_user_id' => $expert->id]);
    $this->assertDatabaseHas('messages', ['chat_id' => $ticket->id, 'user_id' => $expert->id, 'content' => $reply['content']]);
    $this->assertDatabaseCount('messages', 2);

    $this->actingAs($client)->postJson(route('chats.store', $ticket), ['content' => 'А если нет чека?'])->assertCreated();
    $this->getJson(route('chats.messages', $ticket))->assertJsonPath('chat.status', 'waiting')
        ->assertJsonPath('chat.assignee_name', "{$expert->surname} {$expert->name}");

    $this->actingAs($expert)->deleteJson(route('chats.release', $ticket))->assertOk()
        ->assertJsonPath('is_assigned', false)->assertJsonPath('status', 'waiting');
    $this->actingAs($admin)->postJson(route('chats.claim', $ticket))->assertOk()->assertJsonPath('can_reply', true);
    Notification::assertSentTo($client, SupportReplied::class, fn (SupportReplied $notification, array $channels): bool => $notification->chatId === $ticket->id
        && $channels === ['mail']);
    Notification::assertCount(1);
});

it('returns 409 when staff try to claim a closed ticket', function () {
    $ticket = Chat::factory()->inactive()->create();

    $this->actingAs(createChatUser('expert'))->postJson(route('chats.claim', $ticket))->assertConflict();

    expect($ticket->fresh()->assigned_to_user_id)->toBeNull();
});

it('does not give former staff client access to their previously assigned tickets', function () {
    $client = createChatUser();
    $expert = createChatUser('expert');
    $ticket = Chat::factory()->forClient($client)->create(['assigned_to_user_id' => $expert->id]);
    Message::factory()->for($ticket)->for($client)->create();
    $expert->update(['role_id' => $client->role_id]);

    $this->actingAs($expert)->getJson(route('chats.messages', $ticket))->assertNotFound();
    $this->getJson(route('chats.updates'))->assertOk()->assertJsonCount(0, 'chats');
    $this->get(route('chats.index'))->assertInertia(fn (Assert $page) => $page->has('chats', 0));
});

it('seeds new, assigned, and answered tickets using only the owner and responsible staff', function (array $seeders) {
    $this->seed($seeders);
    $tickets = Chat::query()->with(['messages' => fn ($messages) => $messages->orderBy('id'), 'messages.user.role', 'assignee.role'])->get();
    $scenarios = $tickets->map(function (Chat $ticket): string {
        [$question, $answer] = [$ticket->messages->first(), $ticket->messages->get(1)];
        expect($question->user_id)->toBe($ticket->client_id)
            ->and($question->user->hasRole('client'))->toBeTrue();
        if ($ticket->assigned_to_user_id !== null) {
            expect($ticket->assignee->isSupportStaff())->toBeTrue();
        }
        if ($answer !== null) {
            expect($answer->user_id)->toBe($ticket->assigned_to_user_id);
        }

        return $answer ? 'answered' : ($ticket->assignee ? 'assigned' : 'new');
    })->unique();

    expect($scenarios->all())->toContain('new', 'assigned', 'answered');
})->with([
    'realistic' => [[RealisticRoleSeeder::class, AdminSeeder::class, RealisticUserSeeder::class, RealisticChatSeeder::class]],
    'faker' => [[FakerRoleSeeder::class, AdminSeeder::class, FakerUserSeeder::class, FakerChatSeeder::class]],
]);

it('lets only a MoonShine admin reassign support tickets to eligible staff', function () {
    $expert = createChatUser('expert');
    $replacement = createChatUser('expert');
    $client = createChatUser();
    $admin = createChatUser('admin');
    $ticket = Chat::factory()->create(['assigned_to_user_id' => $expert->id]);
    $url = route('moonshine.crud.update', ['resourceUri' => app(ChatResource::class)->getUriKey(), 'resourceItem' => $ticket->id]);
    $payload = ['name' => $ticket->name, 'assigned_to_user_id' => $replacement->id, 'is_active' => true];

    $this->actingAs($expert)->putJson($url, $payload)->assertForbidden();
    $this->actingAs($admin)->putJson($url, [...$payload, 'assigned_to_user_id' => $client->id])
        ->assertUnprocessable()->assertJsonValidationErrors('assigned_to_user_id');
    expect($ticket->fresh()->assigned_to_user_id)->toBe($expert->id);

    $this->putJson($url, $payload)->assertOk();
    expect($ticket->fresh()->assigned_to_user_id)->toBe($replacement->id);

    $reply = ['content' => 'Теперь я занимаюсь обращением.'];
    $this->actingAs($expert)->postJson(route('chats.store', $ticket), $reply)->assertForbidden();
    $this->actingAs($replacement)->postJson(route('chats.store', $ticket), $reply)->assertCreated();

    $this->actingAs($admin)->putJson($url, [...$payload, 'assigned_to_user_id' => null])->assertOk();
    expect($ticket->fresh()->assigned_to_user_id)->toBeNull();
});
