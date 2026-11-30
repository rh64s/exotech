<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserService
{
    /** @return array{user: array<string, mixed>} */
    public function profilePageData(User $user): array
    {
        return [
            'user' => [
                ...$user->only(['name', 'surname', 'patronymic', 'phone', 'email']),
                'avatar_url' => $user->avatar_path
                    ? Storage::disk('public')->url($user->avatar_path)
                    : null,
            ],
        ];
    }

    /** @param array<string, mixed> $validated */
    public function updateProfile(User $user, array $validated): void
    {
        $user->update($validated);
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);
    }

    public function updateAvatar(User $user, UploadedFile $avatar): void
    {
        $extension = $avatar->extension();
        $path = "avatars/{$user->id}.{$extension}";

        if ($user->avatar_path && $user->avatar_path !== $path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $avatar->storeAs('avatars', "{$user->id}.{$extension}", 'public');
        $user->forceFill(['avatar_path' => $path])->save();
    }
}
