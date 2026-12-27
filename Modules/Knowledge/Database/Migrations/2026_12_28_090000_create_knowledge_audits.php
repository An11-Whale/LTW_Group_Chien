<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_audits', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 64);
            $table->foreignId('actor_id')->constrained('users');
            $table->string('event', 48);
            $table->string('subject_type', 16);
            $table->unsignedBigInteger('subject_id');
            $table->uuid('request_key');
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['scope_key', 'subject_type', 'subject_id'], 'knw_aud_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_audits');
    }
};
