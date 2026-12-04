<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSupportStaff();
    }

    public function view(User $user, User $item): bool
    {
        return $user->isSupportStaff();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, User $item): bool
    {
        return false;
    }

    public function setBlocked(User $user, User $item): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, User $item): bool
    {
        return $user->hasRole('admin');
    }

    public function restore(User $user, User $item): bool
    {
        return $user->hasRole('admin');
    }

    public function forceDelete(User $user, User $item): bool
    {
        return $user->hasRole('admin');
    }

    public function massDelete(User $user): bool
    {
        return false;
    }
}
