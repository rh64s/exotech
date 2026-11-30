<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfilePasswordController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('auth/ChangePassword');
    }

    public function update(UpdatePasswordRequest $request, UserService $userService): RedirectResponse
    {
        $userService->updatePassword($request->user(), $request->validated('password'));

        return back()->with('success', 'Пароль изменён.');
    }
}
