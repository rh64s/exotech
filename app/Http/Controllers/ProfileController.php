<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('auth/Profile', [
            'user' => [
                ...$user->only(['name', 'surname', 'patronymic', 'phone', 'email']),
                'avatar_url' => $user->avatar_path
                    ? Storage::disk('public')->url($user->avatar_path)
                    : null,
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Данные профиля обновлены.');
    }

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        $user = $request->user();
        $avatar = $request->file('avatar');
        $extension = $avatar->extension();
        $path = "avatars/{$user->id}.{$extension}";

        if ($user->avatar_path && $user->avatar_path !== $path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $avatar->storeAs('avatars', "{$user->id}.{$extension}", 'public');
        $user->forceFill(['avatar_path' => $path])->save();

        return back()->with('success', 'Аватар обновлён.');
    }
}
