<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vendor_bill_id')
                ->constrained('invoice_vendor_bills')
                ->restrictOnDelete();

            $table->string('original_filename', 255);
            $table->string('stored_filename', 255);
            $table->string('disk', 50);
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->string('file_extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->string('upload_status', 30);

            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('vendor_bill_id');
            $table->index('sha256');
            $table->index('uploaded_by');
            $table->index('upload_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_attachments');
    }
};
