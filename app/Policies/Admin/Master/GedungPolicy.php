<?php

namespace App\Policies\Admin\Master;

use App\Models\Admin\Master\Gedung;
use App\Models\User;

class GedungPolicy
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

    public function update(User $user, Gedung $gedung): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function delete(User $user, Gedung $gedung): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }
}
