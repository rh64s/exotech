<?php

namespace App\Http\Services;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChatService
{
    public function createTicket(User $client, string $subject, string $content): Chat
    {
        return DB::transaction(function () use ($client, $subject, $content): Chat {
            $chat = $client->chats()->create(['name' => $subject]);
            $chat->messages()->create(['content' => $content, 'user_id' => $client->id]);

            return $chat;
        });
    }

    public function claim(Chat $chat, User $staff): bool
    {
        return Chat::query()->whereKey($chat->id)
            ->where('is_active', true)
            ->whereNull('assigned_to_user_id')
            ->update(['assigned_to_user_id' => $staff->id]) === 1;
    }

    public function release(Chat $chat, User $staff): bool
    {
        return Chat::query()->whereKey($chat->id)
            ->where('assigned_to_user_id', $staff->id)
            ->update(['assigned_to_user_id' => null]) === 1;
    }

    public function addMessage(Chat $chat, User $user, string $content): Message
    {
        return DB::transaction(function () use ($chat, $user, $content): Message {
            $current = Chat::query()->lockForUpdate()->findOrFail($chat->id);
            Gate::forUser($user)->authorize('access-chat', $current);
            abort_unless($current->is_active, 403, 'Обращение закрыто.');
            abort_if($user->isSupportStaff() && $current->assigned_to_user_id !== $user->id, 403, 'Ответить может только ответственный.');

            return $current->messages()->create(['content' => $content, 'user_id' => $user->id]);
        });
    }

    /** @return array{id: int, name: ?string, status: 'closed'|'waiting'|'answered'|'open', assignee_name: ?string, is_assigned: bool, can_reply: bool, can_claim: bool, can_release: bool} */
    public function summary(Chat $chat, User $user): array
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
