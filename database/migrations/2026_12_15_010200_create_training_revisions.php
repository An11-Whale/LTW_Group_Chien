<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('record_id')->constrained('training_records')->cascadeOnDelete();
            $t->unsignedInteger('revision');
            $t->string('title', 120);
            $t->json('payload');
            $t->string('payload_hash', 64);
            $t->string('origin', 24)->default('captured');
            $t->timestamps();
            $t->unique(['record_id', 'revision'], 'tr_rev_record_uq');
        });
        // Nâng cấp không mất record đã có. Chỉ chụp bản hiện tại; không bịa lịch sử cũ.
        DB::table('training_records')->orderBy('id')->chunk(100, function ($records) {
            foreach ($records as $r) DB::table('training_revisions')->insert([
                'record_id' => $r->id, 'revision' => $r->revision, 'title' => $r->title,
                'payload' => $r->payload, 'payload_hash' => $r->payload_hash,
                'origin' => 'legacy_current', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function down(): void { Schema::dropIfExists('training_revisions'); }
};
