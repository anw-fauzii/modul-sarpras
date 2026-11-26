<?php

namespace App\Policies\Admin\Master;

use App\Models\Admin\Master\Ruangan;
use App\Models\User;

class RuanganPolicy
{
    public const ROLE_SUPER_ADMIN = 'super admin';

    public function viewAny(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function update(User $user, Ruangan $ruangan): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function delete(User $user, Ruangan $ruangan): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }
}

