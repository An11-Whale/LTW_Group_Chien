<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_evidences', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_ev_doc_fk')
                ->restrictOnDelete();
            $t->string('final_status', 20);
            $t->longText('payload');
            $t->string('payload_sha256', 64);
            $t->string('result_path', 500)->nullable();
            $t->string('result_sha256', 64)->nullable();
            $t->string('documents_sync', 20)->default('pending');
            $t->timestamp('created_at');

            $t->unique('document_id', 'sig_ev_doc_uq');
        });

        Schema::create('sign_status_histories', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_hist_doc_fk')
                ->restrictOnDelete();
            $t->string('event_key', 100);
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->unsignedBigInteger('actor_id')->nullable(); // null = hệ thống
            $t->text('reason')->nullable();
            $t->timestamp('created_at');

            $t->unique(['document_id', 'event_key'], 'sig_hist_doc_evt_uq');
            $t->index('document_id', 'sig_hist_doc_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_status_histories');
        Schema::dropIfExists('sign_evidences');
    }
};
