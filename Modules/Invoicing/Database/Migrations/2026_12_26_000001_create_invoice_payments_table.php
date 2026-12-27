<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_reference', 100)->unique('uq_inv_pay_ref');
            $table->string('status', 32)->default('pending');
            $table->decimal('amount', 18, 4);
            $table->string('currency', 3)->default('VND');
            $table->string('method', 32)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'paid_at'], 'idx_inv_pay_status_paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
    }
};