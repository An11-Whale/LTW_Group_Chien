<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_credit_note_id')
                ->constrained('invoice_credit_notes', indexName: 'fk_inv_cn_items_cn_id')
                ->cascadeOnDelete();
            $table->string('description', 255);
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_price', 18, 4);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('line_total', 18, 4);
            $table->timestamps();

            $table->index('invoice_credit_note_id', 'idx_inv_cn_items_cn_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_credit_note_items');
    }
};