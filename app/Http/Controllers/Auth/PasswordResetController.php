<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetRequest;
use App\Http\Requests\Auth\PasswordResetSendLinkRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function sendLink(PasswordResetSendLinkRequest $request): RedirectResponse
    {
        Password::sendResetLink($request->validated());

        return back()->with(
            'success',
            'Если аккаунт с такой почтой существует, мы отправим ссылку для сброса пароля.',
        );
    }

    public function edit(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return Inertia::render('auth/ResetPassword', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ]);
    }

    public function update(PasswordResetRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->safe()->only(['email', 'password', 'token']),

            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PasswordReset) {
            return to_route('login')->with('success', 'Пароль успешно изменён.');
        }

        return back()->withErrors([
            'email' => 'Ссылка недействительна или срок её действия истёк.',
        ]);
    }
}
