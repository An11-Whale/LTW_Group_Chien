<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PlanPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'subscriptions.plans.view',
            'subscriptions.plans.manage',
            'subscriptions.plans.approve',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Preserve existing role access when upgrading from the legacy permission names.
        $legacyMappings = [
            'plans.viewAny' => 'subscriptions.plans.view',
            'plans.view' => 'subscriptions.plans.view',
            'plans.create' => 'subscriptions.plans.manage',
        ];

        foreach ($legacyMappings as $legacyName => $currentName) {
            $legacyPermission = Permission::query()
                ->where('name', $legacyName)
                ->where('guard_name', 'web')
                ->first();

            if ($legacyPermission === null) {
                continue;
            }

            $currentPermission = Permission::findOrCreate($currentName, 'web');

            foreach ($legacyPermission->roles as $role) {
                $role->givePermissionTo($currentPermission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
