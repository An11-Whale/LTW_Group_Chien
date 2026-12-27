<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_articles', function (Blueprint $t) {
            $t->foreignId('parent_id')->nullable()->constrained('knowledge_articles');
        });
        Schema::table('knowledge_article_versions', function (Blueprint $t) {
            // Chỉ lưu thông tin tham chiếu theo phiên bản. Tệp đính kèm được quản lý riêng.
            $t->longText('context')->nullable();
        });
        Schema::create('knowledge_draft_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('article_id')->constrained('knowledge_articles');
            $t->uuid('request_key');
            $t->char('fingerprint', 64);
            $t->unsignedInteger('revision');
            $t->unique(['article_id', 'request_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_draft_requests');
        Schema::table('knowledge_article_versions', fn (Blueprint $t) => $t->dropColumn('context'));
        Schema::table('knowledge_articles', fn (Blueprint $t) => $t->dropConstrainedForeignId('parent_id'));
    }
};
