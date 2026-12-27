<?php

namespace Modules\Accounting\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccountingRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $accessPermission = Permission::firstOrCreate([
            'name' => 'access Accounting',
            'guard_name' => 'web',
        ]);

        foreach (['Kế toán viên', 'Kế toán trưởng', 'Kiểm soát viên'] as $roleName) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->givePermissionTo($accessPermission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
