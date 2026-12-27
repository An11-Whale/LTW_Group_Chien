<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_article_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('knowledge_articles');
            $table->unsignedInteger('version_number');
            $table->foreignId('editor_id')->constrained('users');
            $table->string('title', 200);
            $table->longText('content');
            $table->text('change_reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['article_id', 'version_number'], 'knw_ver_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_article_versions');
    }
};
