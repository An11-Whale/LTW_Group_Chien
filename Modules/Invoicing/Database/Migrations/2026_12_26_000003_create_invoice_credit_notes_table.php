<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('credit_note_number', 100)->nullable()->unique('uq_inv_cn_number');
            $table->unsignedBigInteger('invoice_id');
            $table->string('status', 32)->default('draft');
            $table->text('reason')->nullable();
            $table->string('currency', 3)->default('VND');
            $table->decimal('subtotal', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status'], 'idx_inv_cn_inv_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_credit_notes');
    }
};