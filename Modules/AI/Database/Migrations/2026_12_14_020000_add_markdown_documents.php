<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('ai_versions', function (Blueprint $t) {
            $t->string('markdown_path')->nullable();
            $t->string('markdown_status', 20)->default('pending');
            $t->text('markdown_error')->nullable();
            $t->json('parse_warnings')->nullable();
            $t->string('parser_version', 50)->nullable();
        });
        Schema::table('ai_chunks', fn (Blueprint $t) => $t->string('format', 10)->default('text'));
    }
    public function down(): void {
        Schema::table('ai_chunks', fn (Blueprint $t) => $t->dropColumn('format'));
        Schema::table('ai_versions', fn (Blueprint $t) => $t->dropColumn(['markdown_path','markdown_status','markdown_error','parse_warnings','parser_version']));
    }
};
