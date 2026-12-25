<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique('sub_plans_code_uq');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('draft')->index('sub_plans_status_idx');
            $table->unsignedBigInteger('active_version_id')->nullable()->index('sub_plans_active_ver_idx');
            $table->unsignedInteger('revision')->default(1);
            $table->string('request_key', 100)->nullable()->unique('sub_plans_req_key_uq');
            $table->unsignedBigInteger('created_by')->nullable()->index('sub_plans_created_by_idx');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sub_plan_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')
                ->constrained('sub_plans')
                ->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 30)->default('draft')->index('sub_pv_status_idx');
            $table->decimal('price', 15, 2)->nullable();
            $table->string('currency', 3)->default('VND');
            $table->string('billing_cycle', 20)->default('month');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('renewal_policy')->nullable();
            $table->text('pause_policy')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->string('request_key', 100)->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index('sub_pv_created_by_idx');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'version_no'], 'sub_pv_plan_ver_uq');
            $table->unique(['plan_id', 'request_key'], 'sub_pv_plan_req_uq');
        });

        Schema::create('sub_plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_version_id')
                ->constrained('sub_plan_versions')
                ->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('limit_value', 100)->nullable();
            $table->string('unit', 40)->nullable();
            $table->timestamps();

            $table->unique(['plan_version_id', 'code'], 'sub_pe_ver_code_uq');
        });

        Schema::create('sub_plan_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_version_id')
                ->constrained('sub_plan_versions')
                ->cascadeOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->string('idempotency_key', 100)->unique('sub_pa_idem_uq');
            $table->unsignedBigInteger('acted_by')->index('sub_pa_acted_by_idx');
            $table->timestamp('acted_at');
            $table->timestamps();
        });

        Schema::create('sub_audits', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 60)->index('sub_audits_entity_type_idx');
            $table->unsignedBigInteger('entity_id')->index('sub_audits_entity_id_idx');
            $table->string('action', 50);
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable()->index('sub_audits_actor_idx');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id'], 'sub_audits_entity_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_audits');
        Schema::dropIfExists('sub_plan_approvals');
        Schema::dropIfExists('sub_plan_entitlements');
        Schema::dropIfExists('sub_plan_versions');
        Schema::dropIfExists('sub_plans');
    }
};