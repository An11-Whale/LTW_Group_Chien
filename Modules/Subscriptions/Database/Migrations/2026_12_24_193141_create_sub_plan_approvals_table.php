<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sub_plan_approvals', function (Blueprint $table): void {
            $table->id();

            // Phiên bản gói dịch vụ cần phê duyệt
            $table->foreignId('plan_version_id')
                ->constrained('sub_plan_versions')
                ->restrictOnDelete();

            // Hành động và trạng thái trước/sau khi thực hiện
            $table->string('action', 30);
            $table->string('from_status', 30);
            $table->string('to_status', 30);

            // Người thực hiện hành động
            $table->foreignId('actor_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Khóa chống xử lý trùng lặp
            $table->string('idempotency_key')
                ->unique('sub_plan_approvals_idempotency_key_unique');

            // Lý do phê duyệt hoặc từ chối (nếu có)
            $table->text('reason')->nullable();

            // Thời điểm ghi nhận lịch sử
            $table->timestamp('created_at')->useCurrent();

            // Hỗ trợ truy vấn lịch sử theo phiên bản
            $table->index(
                ['plan_version_id', 'created_at', 'id'],
                'sub_plan_approvals_version_history_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_plan_approvals');
    }
};