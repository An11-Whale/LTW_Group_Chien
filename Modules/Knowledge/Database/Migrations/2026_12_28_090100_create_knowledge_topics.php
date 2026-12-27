<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_topics', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 64);
            $table->foreignId('parent_id')->nullable()
                ->constrained('knowledge_topics', indexName: 'knw_top_parent_fk')->noActionOnDelete();
            $table->string('name', 120);
            $table->foreignId('created_by')
                ->constrained('users', indexName: 'knw_top_creator_fk')->noActionOnDelete();
            $table->string('status', 16);
            $table->uuid('idempotency_key');
            $table->char('creation_hash', 64);
            $table->timestamps();

            $table->index(['scope_key', 'parent_id'], 'knw_top_parent_idx');
            $table->unique(['scope_key', 'created_by', 'idempotency_key'], 'knw_top_req_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_topics');
    }
};
