<?php

namespace Modules\Invoicing\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class InvoicingPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['create', 'approve', 'issue', 'allocate', 'adjust', 'use-ai'] as $action) {
            Permission::firstOrCreate(['name' => 'invoicing.'.$action, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}