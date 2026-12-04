<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Scheme;
use App\Models\User;

class SchemePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSupportStaff();
    }

    public function view(User $user, Scheme $scheme): bool
    {
        return $user->isSupportStaff();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Scheme $scheme): bool
    {
        return false;
    }

    public function delete(User $user, Scheme $scheme): bool
    {
        return $user->hasRole('admin');
    }

    public function massDelete(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
