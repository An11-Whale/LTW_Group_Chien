<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add approval metadata to plan versions.
     */
    public function up(): void
    {
        Schema::table('sub_plan_versions', function (Blueprint $table): void {
            // The user who approved this version.
            $table->foreignId('approved_by')->nullable();

            // The time when this version was approved.
            $table->timestamp('approved_at')->nullable();

            // Keep the approving user's reference.
            // Do not cascade-delete approval metadata.
            $table->foreign(
                'approved_by',
                'sub_pv_approved_by_fk'
            )
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Remove approval metadata.
     */
    public function down(): void
    {
        Schema::table('sub_plan_versions', function (Blueprint $table): void {
            $table->dropForeign('sub_pv_approved_by_fk');
            $table->dropColumn('approved_by');
            $table->dropColumn('approved_at');
        });
    }
};