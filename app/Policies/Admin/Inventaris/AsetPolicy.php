<?php

namespace App\Policies\Admin\Inventaris;

use App\Models\Admin\Inventaris\Aset;
use App\Models\User;

class AsetPolicy
{
    public const ROLE_SUPER_ADMIN = 'super admin';

    public function viewAny(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function view(User $user, Aset $aset): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function update(User $user, Aset $aset): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function bulkUpdate(User $user): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function delete(User $user, Aset $aset): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }
}
