<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('scope_key', 64);
            $t->unsignedInteger('latest');
            $t->timestamp('revoked_at')->nullable();
            $t->uuid('revoke_key')->nullable();
            $t->string('reason', 200)->nullable();
            $t->index(['owner_id', 'scope_key'], 'knw_att_owner_idx');
        });
        Schema::create('knowledge_attachment_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attachment_id')->constrained('knowledge_attachments');
            $t->unsignedInteger('revision');
            $t->foreignId('actor_id')->constrained('users');
            $t->uuid('request_key');
            $t->char('fingerprint', 64);
            $t->string('filename', 160);
            $t->string('mime', 128);
            $t->unsignedInteger('bytes');
            $t->char('checksum', 64);
            $t->uuid('storage_key')->unique('knw_att_storage_uq');
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['attachment_id', 'revision'], 'knw_att_version_uq');
            $t->unique(['actor_id', 'request_key'], 'knw_att_request_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_attachment_versions');
        Schema::dropIfExists('knowledge_attachments');
    }
};
