<?php

namespace App\Http\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(string $email, string $password, bool $remember): void
    {
        if (! Auth::attempt(['email' => $email, 'password' => $password, 'blocked' => false], $remember)) {
            throw ValidationException::withMessages([
                // тут login, чтобы не возиться с тем, что на форме надо под иным ключом принимать ответ от валидки
                'login' => 'Неверный email/телефон или пароль.',
            ]);
        }
    }

    /** @param array<string, mixed> $validated */
    public function register(array $validated): void
    {
        $role = Role::firstWhere(['name' => 'client']);
        $user = User::create([
            ...$validated,
            'role_id' => $role->id,
        ]);

        Auth::login($user);
    }
}
