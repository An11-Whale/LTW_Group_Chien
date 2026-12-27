<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_articles', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 64);
            $table->foreignId('topic_id')->constrained('knowledge_topics');
            $table->foreignId('author_id')->constrained('users');
            $table->string('status', 24);
            $table->uuid('idempotency_key');
            $table->char('creation_hash', 64);
            $table->timestamps();
            $table->unique(['scope_key', 'author_id', 'idempotency_key'], 'knw_art_req_uq');
            $table->index(['scope_key', 'author_id', 'status'], 'knw_art_list_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_articles');
    }
};
