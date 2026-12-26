<?php

namespace Database\\Seeders;

use App\\Models\\SystemModule;
use App\\Services\\ModuleRegistry;
use Illuminate\\Database\\Seeder;
use Spatie\\Permission\\Models\\Permission;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (app(ModuleRegistry::class)->all() as $module) {
            SystemModule::updateOrCreate(
                ['code' => $module['code']],
                collect($module)->only([
                    'label',
                    'icon',
                    'color',
                    'enabled',
                    'sort_order',
                ])->all()
            );

            Permission::firstOrCreate([
                'name' => 'access '.$module['code'],
                'guard_name' => 'web',
            ]);
        }

        $this->call(PlanPermissionSeeder::class);
    }
}
