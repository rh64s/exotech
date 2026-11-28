<?php

namespace App\Http\Controllers;

use App\Http\Resources\ChatMessageResource;
use App\Http\Services\ChatService;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request, ChatService $support): Response
    {
        $user = $this->user($request);

        return Inertia::render('chat/Chats', [
            'chats' => fn () => $this->tickets($request, $user, $support),
            'isStaff' => $user->isSupportStaff(),
        ]);
    }

    public function updates(Request $request, ChatService $support): JsonResponse
    {
        return response()->json([
            'chats' => $this->tickets($request, $this->user($request), $support),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    /** @return list<array<string, mixed>> */
    private function tickets(Request $request, User $user, ChatService $support): array
    {
        $query = Chat::query();
        if (! $user->isSupportStaff()) {
            $query->where('client_id', $user->id);
        }

        return $query
            ->with(['latestMessage.user:id,name,role_id', 'latestMessage.user.role', 'assignee:id,name,surname'])
            ->withMax('messages', 'id')
            ->orderByDesc('messages_max_id')
            ->orderByDesc('chats.id')
            ->get()
            ->map(fn (Chat $chat): array => [
                ...$support->summary($chat, $user),
                'last_message' => $chat->latestMessage
                    ? ChatMessageResource::make($chat->latestMessage)->resolve($request)
                    : null,
            ])->all();
    }

    public function createTicket(Request $request, ChatService $support): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->hasRole('client'), 403);
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:4000'],
        ]);

        return to_route('chats.show', $support->createTicket($user, $validated['subject'], $validated['content']));
    }

    public function show(Request $request, Chat $chat, ChatService $support): Response
    {
        Gate::authorize('access-chat', $chat);

        return Inertia::render('chat/Chat', [
            'chat' => $support->summary($chat, $this->user($request)),
        ]);
    }

    public function messages(Request $request, Chat $chat, ChatService $support): JsonResponse
    {
        Gate::authorize('access-chat', $chat);
        $validated = $request->validate([
            'before' => ['sometimes', 'integer', 'min:1', 'prohibits:after'],
            'after' => ['sometimes', 'integer', 'min:1'],
        ]);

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

        return response()->json([
            'messages' => ChatMessageResource::collection($page->values())->resolve($request),
            'has_more' => $messages->count() > 30,
            'chat' => $support->summary($chat, $this->user($request)),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    public function store(Request $request, Chat $chat, ChatService $support): JsonResponse
    {
        Gate::authorize('access-chat', $chat);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:4000'],
        ]);

        $message = $support->addMessage($chat, $this->user($request), $validated['content']);

        return response()->json(ChatMessageResource::make($message->load('user:id,name'))->resolve($request), 201);
    }

    public function claim(Request $request, Chat $chat, ChatService $support): JsonResponse
    {
        $staff = $this->user($request);
        abort_unless($staff->isSupportStaff(), 403);
        abort_unless($support->claim($chat, $staff), 409, 'Обращение уже занято или закрыто.');

        return response()->json($support->summary($chat->refresh(), $staff));
    }

    public function release(Request $request, Chat $chat, ChatService $support): JsonResponse
    {
        $staff = $this->user($request);
        abort_unless($staff->isSupportStaff(), 403);
        abort_unless($support->release($chat, $staff), 409, 'Вы больше не ответственный за это обращение.');

        return response()->json($support->summary($chat->refresh(), $staff));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->hasRole('client') || $user->isSupportStaff()), 403);

        return $user;
    }
}
