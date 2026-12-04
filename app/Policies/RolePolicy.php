<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, Role $item): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Role $item): bool
    {
        return false;
    }

    public function delete(User $user, Role $item): bool
    {
        return false;
    }

    public function restore(User $user, Role $item): bool
    {
        return false;
    }

    public function forceDelete(User $user, Role $item): bool
    {
        return false;
    }

    public function massDelete(User $user): bool
    {
        return false;
    }
}
