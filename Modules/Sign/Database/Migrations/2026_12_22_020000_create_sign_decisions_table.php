<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_decisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_dec_doc_fk')
                ->restrictOnDelete();
            $t->foreignId('signer_id')
                ->constrained('sign_signers', 'id', 'sig_dec_signer_fk')
                ->restrictOnDelete();
            $t->string('decision', 24);
            $t->text('reason')->nullable();
            $t->string('checksum', 64);
            $t->string('idempotency_key', 64);
            $t->json('evidence')->nullable();
            $t->timestamp('decided_at');
            $t->timestamps();

            $t->unique(['document_id', 'signer_id'], 'sig_dec_doc_signer_uq');
            $t->unique('idempotency_key', 'sig_dec_idem_uq');
            $t->index(['document_id', 'decision'], 'sig_dec_doc_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_decisions');
    }
};
