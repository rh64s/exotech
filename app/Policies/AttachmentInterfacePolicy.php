<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AttachmentInterface;
use App\Models\User;

class AttachmentInterfacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSupportStaff();
    }

    public function view(User $user, AttachmentInterface $interface): bool
    {
        return $user->isSupportStaff();
    }
}
