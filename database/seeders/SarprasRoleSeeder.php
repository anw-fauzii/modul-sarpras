<?php

namespace Database\Seeders;

use App\Policies\Admin\Master\GedungPolicy;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SarprasRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::query()->firstOrCreate([
            'name' => GedungPolicy::ROLE_SUPER_ADMIN,
            'guard_name' => 'web',
        ]);
    }
}

