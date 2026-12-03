<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('auth/Register');
    }

    public function store(RegisterRequest $request, AuthService $authService): RedirectResponse
    {
        $authService->register($request->validated());

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
