<?php

namespace App\Http\Services;

use App\Models\Module;
use App\Models\User;

class WishlistService
{
    public function add(User $user, Module $module): void
    {
        abort_if($module->frame()->exists(), 404);

        $user->wishlist()->syncWithoutDetaching([$module->id]);
    }

    public function remove(User $user, Module $module): void
    {
        $user->wishlist()->detach($module->id);
    }
}
