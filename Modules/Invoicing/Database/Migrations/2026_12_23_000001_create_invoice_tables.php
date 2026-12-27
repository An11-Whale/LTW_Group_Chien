<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bản chụp dòng nguồn, dùng để chống lập trùng số lượng (AC-01)
        Schema::create('invoice_sources', function (Blueprint $t) {
            $t->id();
            $t->string('source_type', 30);
            $t->string('source_code', 60);
            $t->string('source_line', 30);
            $t->string('description');
            $t->decimal('quantity_ordered', 18, 3);
            $t->decimal('quantity_delivered', 18, 3)->default(0);
            $t->decimal('quantity_invoiced', 18, 3)->default(0);
            $t->decimal('unit_price', 18, 2);
            $t->char('currency', 3);
            $t->timestamps();
            $t->unique(['source_type', 'source_code', 'source_line'], 'inv_src_uq');
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('created_by')->constrained('users');
            $t->uuid('idempotency_key');
            $t->string('partner_name');
            $t->string('partner_tax_code', 30)->nullable();
            $t->string('status', 30)->default('draft');
            $t->char('currency', 3);
            $t->date('due_date')->nullable();
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('tax_total', 18, 2)->default(0);
            $t->decimal('total', 18, 2)->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['created_by', 'idempotency_key'], 'inv_idem_uq');
            $t->index('status', 'inv_status_ix');
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices');
            $t->foreignId('invoice_source_id')->nullable()->constrained('invoice_sources');
            $t->string('description');
            $t->decimal('quantity', 18, 3);
            $t->decimal('unit_price', 18, 2);
            $t->decimal('line_total', 18, 2);
            $t->timestamps();
        });

        Schema::create('invoice_taxes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices');
            $t->string('tax_name', 60);
            $t->unsignedInteger('rate_bps'); // 1000 = 10%
            $t->decimal('base_amount', 18, 2);
            $t->decimal('tax_amount', 18, 2);
            $t->timestamps();
        });

        Schema::create('invoice_approvals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices');
            $t->foreignId('user_id')->constrained('users');
            $t->string('action', 20); // submitted, approved, rejected
            $t->text('reason')->nullable();
            $t->unsignedInteger('invoice_version');
            $t->timestamps();
        });

        Schema::create('invoice_number_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 40)->unique('inv_seq_scope_uq');
            $t->unsignedBigInteger('next_number')->default(1);
            $t->timestamps();
        });

        // Tách riêng: hóa đơn nháp chưa có số, SQL Server không cho nhiều NULL trong unique
        Schema::create('invoice_numbers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->unique('inv_num_invoice_uq')->constrained('invoices');
            $t->string('scope', 40);
            $t->string('number', 40);
            $t->timestamps();
            $t->unique(['scope', 'number'], 'inv_num_uq');
        });

        // Hóa đơn nhà cung cấp (MF-03), trùng nhà cung cấp + số hóa đơn bị chặn
        Schema::create('invoice_vendor_bills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('created_by')->constrained('users');
            $t->string('vendor_code', 60);
            $t->string('vendor_name');
            $t->string('bill_number', 60);
            $t->date('bill_date');
            $t->string('po_code', 60)->nullable(); // đơn mua liên kết
            $t->char('currency', 3);
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('tax_total', 18, 2)->default(0);
            $t->decimal('total', 18, 2)->default(0);
            $t->string('status', 30)->default('draft');
            // Duyệt chênh lệch vượt ngưỡng
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->text('approval_note')->nullable();
            // Gửi hạch toán
            $t->string('posting_status', 30)->nullable();
            $t->string('accounting_ref', 60)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['vendor_code', 'bill_number'], 'inv_vbill_uq');
            $t->index('status', 'inv_vbill_status_ix');
        });

        Schema::create('invoice_vendor_bill_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_bill_id')->constrained('invoice_vendor_bills');
            $t->string('description');
            $t->decimal('quantity', 18, 3);
            $t->decimal('unit_price', 18, 2);
            $t->decimal('line_total', 18, 2);
            $t->string('po_code', 60)->nullable();
            $t->string('receipt_code', 60)->nullable();
            $t->timestamps();
        });

        // Kết quả đối chiếu 3 nguồn theo từng dòng
        Schema::create('invoice_vendor_bill_matches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_bill_id')->constrained('invoice_vendor_bills');
            $t->foreignId('vendor_bill_item_id')->constrained('invoice_vendor_bill_items');
            $t->decimal('po_quantity', 18, 3)->nullable();
            $t->decimal('received_quantity', 18, 3)->nullable();
            $t->decimal('po_unit_price', 18, 2)->nullable();
            $t->decimal('quantity_variance', 18, 3)->default(0);
            $t->decimal('price_variance', 18, 2)->default(0);
            $t->decimal('held_quantity', 18, 3)->default(0); // treo phần chưa nhận hàng
            $t->string('result', 30); // matched, over_threshold, missing_receipt
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['invoice_vendor_bill_matches', 'invoice_vendor_bill_items', 'invoice_vendor_bills', 'invoice_numbers', 'invoice_number_sequences', 'invoice_approvals', 'invoice_taxes',
            'invoice_items', 'invoices', 'invoice_sources'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
