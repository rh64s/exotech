<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\CreateTicketRequest;
use App\Http\Requests\Chat\ListChatMessagesRequest;
use App\Http\Requests\Chat\StoreChatMessageRequest;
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
    public function index(Request $request, ChatService $chatService): Response
    {
        return Inertia::render('chat/Chats', $chatService->chatsPageData($request, $this->user($request)));
    }

    public function updates(Request $request, ChatService $chatService): JsonResponse
    {
        return response()->json(
            $chatService->updatesData($request, $this->user($request)),
            headers: ['Cache-Control' => 'no-store'],
        );
    }

    public function createTicket(CreateTicketRequest $request, ChatService $chatService): RedirectResponse
    {
        $validated = $request->validated();

        return to_route('chats.show', $chatService->createTicket($request->user(), $validated['subject'], $validated['content']));
    }

    public function show(Request $request, Chat $chat, ChatService $chatService): Response
    {
        Gate::authorize('access-chat', $chat);

        return Inertia::render('chat/Chat', $chatService->chatPageData($chat, $this->user($request)));
    }

    public function messages(ListChatMessagesRequest $request, Chat $chat, ChatService $chatService): JsonResponse
    {
        return response()->json(
            $chatService->messagesData($chat, $request->user(), $request->validated(), $request),
            headers: ['Cache-Control' => 'no-store'],
        );
    }

    public function store(StoreChatMessageRequest $request, Chat $chat, ChatService $chatService): JsonResponse
    {
        return response()->json(
            $chatService->addMessageData($chat, $request->user(), $request->validated('content'), $request),
            201,
        );
    }

    public function claim(Request $request, Chat $chat, ChatService $chatService): JsonResponse
    {
        $staff = $this->user($request);
        abort_unless($staff->isSupportStaff(), 403);
        $summary = $chatService->claim($chat, $staff);
        abort_if($summary === null, 409, 'Обращение уже занято или закрыто.');

        return response()->json($summary);
    }

    public function release(Request $request, Chat $chat, ChatService $chatService): JsonResponse
    {
        $staff = $this->user($request);
        abort_unless($staff->isSupportStaff(), 403);
        $summary = $chatService->release($chat, $staff);
        abort_if($summary === null, 409, 'Вы больше не ответственный за это обращение.');

        return response()->json($summary);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->hasRole('client') || $user->isSupportStaff()), 403);

        return $user;
    }
}
