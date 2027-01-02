<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique('sub_subs_code_uq');
            $table->unsignedBigInteger('customer_id')->index('sub_subs_cust_idx');
            $table->foreignId('plan_id')
                ->constrained('sub_plans')
                ->restrictOnDelete();
            $table->foreignId('plan_version_id')
                ->constrained('sub_plan_versions')
                ->restrictOnDelete();

            $table->string('status', 30)->default('draft')->index('sub_subs_status_idx');

            // Snapshot giá & chu kỳ tại thời điểm đăng ký (BR-02)
            $table->decimal('price_snapshot', 15, 2);
            $table->string('currency', 3)->default('VND');
            $table->string('billing_cycle', 20)->default('month');

            $table->date('start_date');
            $table->date('end_date')->nullable();

            // Xác nhận / Ký hợp đồng
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->text('confirmation_note')->nullable();

            // Thu đầu & Kích hoạt (BR-04)
            $table->boolean('first_payment_verified')->default(false);
            $table->timestamp('activated_at')->nullable();
            $table->unsignedBigInteger('activated_by')->nullable();

            // Concurrency & Idempotency (BR-03, BR-05)
            $table->unsignedInteger('revision')->default(1);
            $table->string('request_key', 100)->nullable()->unique('sub_subs_req_key_uq');
            $table->string('activation_idempotency_key', 100)->nullable()->unique('sub_subs_act_idem_uq');

            $table->unsignedBigInteger('created_by')->nullable()->index('sub_subs_created_idx');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sub_subscription_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')
                ->constrained('sub_subscriptions')
                ->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('limit_value', 100)->nullable();
            $table->string('unit', 40)->nullable();
            $table->boolean('is_granted')->default(false);
            $table->timestamps();

            $table->unique(['subscription_id', 'code'], 'sub_se_sub_code_uq');
        });

        Schema::create('sub_billing_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')
                ->constrained('sub_subscriptions')
                ->cascadeOnDelete();
            $table->string('billing_period_key', 60);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('VND');
            $table->string('status', 30)->default('scheduled');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->timestamps();

            $table->unique(['subscription_id', 'billing_period_key'], 'sub_bp_sub_period_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_billing_periods');
        Schema::dropIfExists('sub_subscription_entitlements');
        Schema::dropIfExists('sub_subscriptions');
    }
};