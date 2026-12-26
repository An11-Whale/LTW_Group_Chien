<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropUnique('plans_code_unique');
            $table->dropIndex('plans_status_index');
        });

        Schema::rename('plans', 'sub_plans');

        Schema::table('sub_plans', function (Blueprint $table): void {
            $table->string('status', 30)->default('draft')->change();
            $table->unsignedBigInteger('active_version_id')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();

            $table->unique('code', 'sub_plans_code_unique');
            $table->index('status', 'sub_plans_status_idx');
            $table->index('active_version_id', 'sub_plans_active_ver_idx');
            $table->index('created_by', 'sub_plans_created_by_idx');
        });
    }

    public function down(): void
    {
        Schema::table('sub_plans', function (Blueprint $table): void {
            $table->dropUnique('sub_plans_code_unique');
            $table->dropIndex('sub_plans_status_idx');
            $table->dropIndex('sub_plans_active_ver_idx');
            $table->dropIndex('sub_plans_created_by_idx');
            $table->dropColumn([
                'active_version_id',
                'revision',
                'created_by',
            ]);
        });

        Schema::rename('sub_plans', 'plans');

        Schema::table('plans', function (Blueprint $table): void {
            $table->unique('code', 'plans_code_unique');
            $table->index('status', 'plans_status_index');
        });
    }
};
