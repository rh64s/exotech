<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(Request $request, UserService $userService): Response
    {
        return Inertia::render('auth/Profile', $userService->profilePageData($request->user()));
    }

    public function update(UpdateProfileRequest $request, UserService $userService): RedirectResponse
    {
        $userService->updateProfile($request->user(), $request->validated());

        return back()->with('success', 'Данные профиля обновлены.');
    }

    public function updateAvatar(UpdateAvatarRequest $request, UserService $userService): RedirectResponse
    {
        $userService->updateAvatar($request->user(), $request->validated('avatar'));

        return back()->with('success', 'Аватар обновлён.');
    }
}
