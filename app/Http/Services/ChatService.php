<?php

namespace App\Http\Services;

use App\Http\Resources\ChatMessageResource;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Notifications\SupportReplied;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChatService
{
    /** @return array<string, mixed> */
    public function chatsPageData(Request $request, User $user): array
    {
        return [
            'chats' => fn () => $this->tickets($request, $user),
            'isStaff' => $user->isSupportStaff(),
        ];
    }

    /** @return array{chats: list<array<string, mixed>>} */
    public function updatesData(Request $request, User $user): array
    {
        return ['chats' => $this->tickets($request, $user)];
    }

    /** @return array<string, mixed> */
    public function chatPageData(Chat $chat, User $user): array
    {
        return ['chat' => $this->summary($chat, $user)];
    }

    /** @return list<array<string, mixed>> */
    private function tickets(Request $request, User $user): array
    {
        $isStaff = $user->isSupportStaff();
        $query = Chat::query();
        if (! $isStaff) {
            $query->where('client_id', $user->id);
        }

        $tickets = $query
            ->with(['latestMessage.user:id,name,role_id', 'latestMessage.user.role', 'assignee:id,name,surname'])
            ->withMax('messages', 'id')
            ->orderByDesc('messages_max_id')
            ->orderByDesc('chats.id')
            ->get()
            ->map(fn (Chat $chat): array => [
                ...$this->summary($chat, $user),
                'last_message' => $chat->latestMessage
                    ? ChatMessageResource::make($chat->latestMessage)->resolve($request)
                    : null,
            ]);

        if ($isStaff) {
            $tickets = $tickets->sortBy(fn (array $ticket): bool => $ticket['status'] !== 'waiting');
        }

        return $tickets->values()->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function messagesData(Chat $chat, User $user, array $validated, Request $request): array
    {
        $isRefreshing = isset($validated['after']);
        $query = $chat->messages()->with('user:id,name');
        if (isset($validated['before'])) {
            $query->where('id', '<', (int) $validated['before']);
        } elseif ($isRefreshing) {
            $query->where('id', '>', (int) $validated['after']);
        }
        $messages = $query->orderBy('id', $isRefreshing ? 'asc' : 'desc')->limit(31)->get();

        $page = $messages->take(30);
        if (! $isRefreshing) {
            $page = $page->reverse();
        }

        return [
            'messages' => ChatMessageResource::collection($page->values())->resolve($request),
            'has_more' => $messages->count() > 30,
            'chat' => $this->summary($chat, $user),
        ];
    }

    /**
     * создание чата пользователем вместе с первым сообщением
     *
     * @param  User  $client  кто конкретно
     * @param  string  $subject  тема
     */
    public function createTicket(User $client, string $subject, string $content): Chat
    {
        return DB::transaction(function () use ($client, $subject, $content): Chat {
            $chat = $client->chats()->create(['name' => $subject]);
            $chat->messages()->create(['content' => $content, 'user_id' => $client->id]);

            return $chat;
        });
    }

    /** @return array<string, mixed>|null */
    public function claim(Chat $chat, User $staff): ?array
    {
        $updated = Chat::query()->whereKey($chat->id)
            ->where('is_active', true)
            ->whereNull('assigned_to_user_id')
            ->update(['assigned_to_user_id' => $staff->id]) === 1;

        return $updated ? $this->summary($chat->refresh(), $staff) : null;
    }

    /** @return array<string, mixed>|null */
    public function release(Chat $chat, User $staff): ?array
    {
        $updated = Chat::query()->whereKey($chat->id)
            ->where('assigned_to_user_id', $staff->id)
            ->update(['assigned_to_user_id' => null]) === 1;

        return $updated ? $this->summary($chat->refresh(), $staff) : null;
    }

    /** @return array<string, mixed> */
    public function addMessageData(Chat $chat, User $user, string $content, Request $request): array
    {
        $message = $this->addMessage($chat, $user, $content);

        return ChatMessageResource::make($message->load('user:id,name'))->resolve($request);
    }

    private function addMessage(Chat $chat, User $user, string $content): Message
    {
        return DB::transaction(function () use ($chat, $user, $content): Message {
            $current = Chat::query()->lockForUpdate()->findOrFail($chat->id);
            Gate::forUser($user)->authorize('access-chat', $current);
            abort_unless($current->is_active, 403, 'Обращение закрыто.');
            $userIsStaff = $user->isSupportStaff();
            abort_if($userIsStaff && $current->assigned_to_user_id !== $user->id, 403, 'Ответить может только ответственный.');
            $message = $current->messages()->create(['content' => $content, 'user_id' => $user->id]);

            if ($userIsStaff) {
                $current->client?->notify((new SupportReplied($current->id))->afterCommit());
            }

            return $message;
        });
    }

    /** @return array{id: int, name: ?string, status: 'closed'|'waiting'|'answered'|'open', assignee_name: ?string, is_assigned: bool, can_reply: bool, can_claim: bool, can_release: bool} */
    private function summary(Chat $chat, User $user): array
    {
        $chat->loadMissing(['assignee:id,name,surname', 'latestMessage.user.role']);
        $staff = $user->isSupportStaff();
        $assigned = $chat->assigned_to_user_id !== null;
        $assignedToViewer = $staff && $chat->assigned_to_user_id === $user->id;
        $latest = $chat->latestMessage;

        return [
            'id' => $chat->id,
            'name' => $chat->name,
            'status' => match (true) {
                ! $chat->is_active => 'closed',
                $chat->client_id !== null && $latest?->user_id === $chat->client_id => 'waiting',
                $latest?->user?->isSupportStaff() === true => 'answered',
                default => 'open',
            },
            'assignee_name' => $chat->assignee ? trim("{$chat->assignee->surname} {$chat->assignee->name}") : null,
            'is_assigned' => $assigned,
            'can_reply' => $chat->is_active && ($user->hasRole('client') || $assignedToViewer),
            'can_claim' => $chat->is_active && $staff && ! $assigned,
            'can_release' => $assignedToViewer,
        ];
    }
}
