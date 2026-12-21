<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng đào tạo riêng: không giả làm ledger, stock, payment hoặc AI registry.
        // Schema Builder + tên index ngắn để có thể kiểm tra nhiều DB driver.
        Schema::create('training_records', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('module', 32);
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('title', 120);
            $t->json('payload');
            $t->unsignedInteger('revision')->default(1);
            $t->string('payload_hash', 64);
            $t->uuid('idempotency_key');
            $t->timestamps();
            $t->unique(['owner_id', 'module', 'idempotency_key'], 'tr_rec_idem_uq');
            $t->index(['owner_id', 'module', 'created_at'], 'tr_rec_owner_idx');
        });
        Schema::create('training_runs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('record_id')->constrained('training_records')->cascadeOnDelete();
            $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $t->unsignedInteger('revision');
            $t->string('payload_hash', 64);
            $t->uuid('idempotency_key');
            $t->string('status', 24)->default('queued');
            $t->uuid('run_token')->nullable();
            $t->json('result')->nullable();
            $t->string('error_code', 80)->nullable();
            $t->timestamps();
            $t->unique(['record_id', 'idempotency_key'], 'tr_run_idem_uq');
        });
        Schema::create('training_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('record_id')->constrained('training_records')->cascadeOnDelete();
            $t->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedInteger('revision');
            $t->string('event', 40);
            $t->string('payload_hash', 64);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        // Chỉ rollback DB thực hành. Production phải có backup/restore plan trước.
        Schema::dropIfExists('training_audits');
        Schema::dropIfExists('training_runs');
        Schema::dropIfExists('training_records');
    }
};
