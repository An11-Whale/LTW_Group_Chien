<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ai_collections', function (Blueprint $t) {
            $t->id(); $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('name', 150); $t->text('description')->nullable(); $t->timestamps();
        });
        Schema::create('ai_collection_users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('collection_id')->constrained('ai_collections')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->unique(['collection_id', 'user_id'], 'ai_collection_user_unique');
        });
        Schema::create('ai_documents', function (Blueprint $t) {
            $t->id(); $t->foreignId('collection_id')->constrained('ai_collections')->restrictOnDelete();
            $t->string('title', 200); $t->unsignedBigInteger('current_version_id')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_versions', function (Blueprint $t) {
            $t->id(); $t->foreignId('document_id')->constrained('ai_documents')->restrictOnDelete();
            $t->unsignedInteger('number'); $t->string('path'); $t->string('filename');
            $t->string('extension', 10); $t->string('sha256', 64);
            $t->string('status', 20)->default('pending'); $t->text('error')->nullable();
            $t->unsignedInteger('chunk_count')->default(0);
            $t->string('embedding_model', 100)->nullable();
            $t->string('graph_status', 20)->default('pending'); $t->text('graph_error')->nullable();
            $t->string('run_token', 36)->nullable(); $t->timestamps();
            $t->unique(['document_id', 'number'], 'ai_version_number_unique');
        });
        Schema::create('ai_chunks', function (Blueprint $t) {
            $t->id(); $t->foreignId('version_id')->constrained('ai_versions')->restrictOnDelete();
            $t->string('point_id', 36)->unique('ai_chunk_point_unique');
            $t->unsignedInteger('position'); $t->unsignedInteger('page')->nullable();
            $t->string('section', 200)->nullable(); $t->longText('content'); $t->timestamps();
            $t->unique(['version_id', 'position'], 'ai_chunk_position_unique');
        });
        Schema::create('ai_nodes', function (Blueprint $t) {
            $t->id(); $t->foreignId('collection_id')->constrained('ai_collections')->restrictOnDelete();
            $t->foreignId('version_id')->nullable()->constrained('ai_versions')->restrictOnDelete();
            $t->foreignId('chunk_id')->nullable()->constrained('ai_chunks')->restrictOnDelete();
            $t->string('kind', 30); $t->string('label', 200); $t->string('node_key', 64);
            $t->timestamps(); $t->unique(['collection_id', 'node_key'], 'ai_node_key_unique');
        });
        Schema::create('ai_edges', function (Blueprint $t) {
            $t->id(); $t->foreignId('collection_id')->constrained('ai_collections')->restrictOnDelete();
            $t->foreignId('source_id')->constrained('ai_nodes')->restrictOnDelete();
            $t->foreignId('target_id')->constrained('ai_nodes')->restrictOnDelete();
            $t->foreignId('evidence_chunk_id')->nullable()->constrained('ai_chunks')->restrictOnDelete();
            $t->string('relation', 80); $t->string('origin', 20)->default('structural');
            $t->string('status', 20)->default('approved'); $t->text('evidence_quote')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_conversations', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('collection_id')->constrained('ai_collections')->restrictOnDelete();
            $t->string('title', 150); $t->timestamps();
        });
        Schema::create('ai_messages', function (Blueprint $t) {
            $t->id(); $t->foreignId('conversation_id')->constrained('ai_conversations')->restrictOnDelete();
            $t->string('role', 20); $t->longText('content'); $t->string('status', 20)->default('complete');
            $t->json('citations')->nullable(); $t->string('model', 100)->nullable();
            $t->timestamps();
        });
        Schema::create('ai_settings', function (Blueprint $t) {
            $t->string('key', 80)->primary(); $t->text('value'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ai_settings', 'ai_messages', 'ai_conversations', 'ai_edges', 'ai_nodes', 'ai_chunks',
            'ai_versions', 'ai_documents', 'ai_collection_users', 'ai_collections'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
