<?php

namespace App\Policies\Admin\Master;

use App\Models\Admin\Master\DataBarang;
use App\Models\User;

class DataBarangPolicy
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

    public function update(User $user, DataBarang $dataBarang): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }

    public function delete(User $user, DataBarang $dataBarang): bool
    {
        return $user->hasRole(self::ROLE_SUPER_ADMIN);
    }
}

