<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_documents', function (Blueprint $t): void {
            $t->id();
            $t->string('source_module', 64);
            $t->unsignedBigInteger('source_id');
            $t->string('document_name', 255);
            $t->string('original_filename', 255);
            $t->string('mime_type', 120)->nullable();
            $t->unsignedBigInteger('file_size')->default(0);
            $t->string('file_path', 500);
            $t->string('checksum', 64);
            $t->unsignedInteger('document_version')->default(1);
            $t->unsignedInteger('route_version')->default(1);
            $t->foreignId('parent_document_id')->nullable()
                ->constrained('sign_documents', 'id', 'sig_doc_parent_fk')
                ->restrictOnDelete();
            $t->string('status', 32)->default('draft');
            $t->string('route_type', 24)->default('sequential');
            $t->string('verification_method', 32)->default('token');
            $t->string('idempotency_key', 64);
            $t->string('request_hash', 64);
            $t->timestamp('published_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('locked_at')->nullable();
            $t->foreignId('created_by')
                ->constrained('users', 'id', 'sig_doc_creator_fk')
                ->restrictOnDelete();
            $t->timestamps();

            $t->unique(['created_by', 'idempotency_key'], 'sig_doc_creator_idem_uq');
            $t->index(['source_module', 'source_id', 'document_version'], 'sig_doc_source_ver_idx');
            $t->index(['status', 'expires_at'], 'sig_doc_status_exp_idx');
        });

        Schema::create('sign_signers', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_signer_doc_fk')
                ->restrictOnDelete();
            $t->foreignId('user_id')
                ->constrained('users', 'id', 'sig_signer_user_fk')
                ->restrictOnDelete();
            $t->string('role', 32)->default('signer');
            $t->unsignedInteger('sequence')->default(1);
            $t->string('signing_status', 32)->default('pending');
            $t->string('verification_method', 32)->nullable();
            $t->string('verification_status', 32)->default('unverified');
            $t->json('signature_positions')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('signed_at')->nullable();
            $t->timestamps();

            $t->unique(['document_id', 'user_id'], 'sig_signer_doc_user_uq');
            $t->index(['document_id', 'sequence'], 'sig_signer_doc_seq_idx');
        });

        Schema::create('sign_routes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_route_doc_fk')
                ->restrictOnDelete();
            $t->string('route_type', 24)->default('sequential');
            $t->unsignedInteger('sequence');
            $t->foreignId('signer_id')
                ->constrained('sign_signers', 'id', 'sig_route_signer_fk')
                ->restrictOnDelete();
            $t->string('status', 32)->default('pending');
            $t->timestamp('activated_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();

            $t->unique(['document_id', 'signer_id'], 'sig_route_doc_signer_uq');
            $t->index(['document_id', 'sequence', 'status'], 'sig_route_doc_seq_idx');
        });

        Schema::create('sign_invitations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_inv_doc_fk')
                ->restrictOnDelete();
            $t->foreignId('signer_id')
                ->constrained('sign_signers', 'id', 'sig_inv_signer_fk')
                ->restrictOnDelete();
            $t->string('token_hash', 64);
            $t->string('verification_method', 32)->default('token');
            $t->unsignedSmallInteger('failed_attempts')->default(0);
            $t->unsignedSmallInteger('max_attempts')->default(5);
            $t->timestamp('expires_at');
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->string('revoked_reason', 255)->nullable();
            $t->foreignId('issued_by')
                ->constrained('users', 'id', 'sig_inv_issuer_fk')
                ->restrictOnDelete();
            $t->string('idempotency_key', 64);
            $t->timestamps();

            $t->unique(['token_hash'], 'sig_inv_token_uq');
            $t->unique(['signer_id', 'idempotency_key'], 'sig_inv_signer_idem_uq');
            $t->index(['document_id', 'signer_id', 'revoked_at'], 'sig_inv_doc_signer_idx');
        });

        Schema::create('sign_audit_logs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('document_id')
                ->constrained('sign_documents', 'id', 'sig_audit_doc_fk')
                ->restrictOnDelete();
            $t->foreignId('signer_id')->nullable()
                ->constrained('sign_signers', 'id', 'sig_audit_signer_fk')
                ->restrictOnDelete();
            $t->foreignId('invitation_id')->nullable()
                ->constrained('sign_invitations', 'id', 'sig_audit_inv_fk')
                ->restrictOnDelete();
            $t->foreignId('actor_id')->nullable()
                ->constrained('users', 'id', 'sig_audit_actor_fk')
                ->restrictOnDelete();
            $t->string('event', 64);
            $t->string('from_status', 32)->nullable();
            $t->string('to_status', 32)->nullable();
            $t->string('document_checksum', 64)->nullable();
            $t->json('metadata')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at');

            $t->index(['document_id', 'event', 'created_at'], 'sig_audit_doc_evt_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_audit_logs');
        Schema::dropIfExists('sign_invitations');
        Schema::dropIfExists('sign_routes');
        Schema::dropIfExists('sign_signers');
        Schema::dropIfExists('sign_documents');
    }
};
