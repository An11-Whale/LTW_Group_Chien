<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_ai_extractions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('attachment_id')
                ->constrained('invoice_attachments')
                ->restrictOnDelete();

            $table->uuid('job_id')->unique();
            $table->string('idempotency_key', 100)->nullable();
            $table->char('input_sha256', 64);
            $table->unsignedInteger('source_version');
            $table->string('schema_version', 30);
            $table->string('model_version', 100)->nullable();

            $table->string('status', 30);

            $table->json('extracted_data')->nullable();
            $table->json('field_confidence')->nullable();
            $table->json('field_evidence')->nullable();
            $table->json('warnings')->nullable();

            $table->boolean('abstained')->default(false);
            $table->text('error_message')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('review_status', 30)->default('pending');
            $table->text('review_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index('attachment_id');
            $table->index('status');
            $table->index('review_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_ai_extractions');
    }
};
