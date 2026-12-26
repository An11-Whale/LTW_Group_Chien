<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_plans', function (Blueprint $table): void {
            $table->id();

            $table->string('code', 50)->unique('sub_plans_code_unique');
            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->string('status', 30)->default('draft');

            // Soft reference until sub_plan_versions is created.
            $table->unsignedBigInteger('active_version_id')->nullable();

            $table->unsignedInteger('revision')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();

            $table->index('status', 'sub_plans_status_idx');
            $table->index('active_version_id', 'sub_plans_active_ver_idx');
            $table->index('created_by', 'sub_plans_created_by_idx');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_plans');
    }
};
