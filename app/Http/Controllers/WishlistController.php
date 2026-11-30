<?php

namespace App\Http\Controllers;

use App\Http\Services\WishlistService;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function store(Request $request, Module $module, WishlistService $wishlistService): RedirectResponse
    {
        $wishlistService->add($request->user(), $module);

        return back();
    }

    public function destroy(Request $request, Module $module, WishlistService $wishlistService): RedirectResponse
    {
        $wishlistService->remove($request->user(), $module);

        return back();
    }
}
