<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Minh họa nâng cấp: không sửa migration đã chạy.
        // Không đoán signature request gốc từ payload có thể đã sửa.
        // Record cũ chưa có signature phải từ chối replay key cũ (fail closed).
        Schema::table('training_records', fn (Blueprint $t) => $t->string('creation_hash', 64)->nullable());
    }

    public function down(): void
    {
        Schema::table('training_records', fn (Blueprint $t) => $t->dropColumn('creation_hash'));
    }
};
