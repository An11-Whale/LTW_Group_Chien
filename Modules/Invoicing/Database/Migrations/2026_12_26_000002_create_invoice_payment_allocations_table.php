<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_payment_id')
                ->constrained('invoice_payments', indexName: 'fk_inv_alloc_pay_id')
                ->cascadeOnDelete();
            $table->string('target_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->decimal('allocated_amount', 18, 4);
            $table->string('status', 32)->default('pending');
            $table->text('cancel_reason')->nullable();
            $table->unsignedBigInteger('allocated_by')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->timestamps();

            $table->index(['target_type', 'target_id'], 'idx_inv_alloc_target');
            $table->index(['invoice_payment_id', 'status'], 'idx_inv_alloc_pay_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payment_allocations');
    }
};