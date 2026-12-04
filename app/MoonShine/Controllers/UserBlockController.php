<?php

namespace App\MoonShine\Controllers;

use App\Models\User;
use App\MoonShine\Resources\User\UserResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use MoonShine\Laravel\Http\Controllers\MoonShineController;
use MoonShine\Support\Enums\ToastType;

final class UserBlockController extends MoonShineController
{
    public function __invoke(Request $request, User $user, UserResource $resource): RedirectResponse
    {
        Gate::authorize('setBlocked', $user);

        $validated = $request->validate(['blocked' => ['required', 'boolean']]);
        $user->update(['blocked' => (bool) $validated['blocked']]);

        toast($user->blocked ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.', ToastType::SUCCESS);

        return redirect()->to($resource->getDetailPageUrl($user->id));
    }
}
