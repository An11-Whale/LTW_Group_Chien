<?php

namespace Modules\Knowledge\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class KnowledgePermissionSeeder extends Seeder
{
    // Chỉ tạo quyền, không cấp cho ai.
    public function run(): void
    {
        foreach (['knowledge.topics.create', 'knowledge.articles.create'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
