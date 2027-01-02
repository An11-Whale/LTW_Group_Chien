<?php

namespace Modules\Subscriptions\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SubscriptionsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'access Subscriptions',
            'subscriptions.plans.view',
            'subscriptions.plans.manage',
            'subscriptions.plans.approve',
            // Quyền cho SUB-MF-02
            'subscriptions.contracts.view',
            'subscriptions.contracts.create',
            'subscriptions.contracts.confirm',
            'subscriptions.contracts.activate',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}