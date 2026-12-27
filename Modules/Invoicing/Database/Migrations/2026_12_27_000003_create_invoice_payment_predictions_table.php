<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_payment_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->uuid('prediction_id')->unique('inv_pred_uuid_uq');
            $table->string('model_version', 100);
            $table->string('dataset_version', 100)->nullable();
            $table->dateTime('predicted_at')->nullable()->index('inv_pred_at_idx');
            $table->dateTime('feature_as_of');
            // Null khi mo hinh abstain
            $table->decimal('probability_on_time', 6, 5)->nullable();
            $table->decimal('probability_late', 6, 5)->nullable();
            $table->decimal('probability_very_late', 6, 5)->nullable();
            $table->string('predicted_class', 20)->nullable(); // ON_TIME, LATE, VERY_LATE
            $table->string('risk_group', 30)->nullable();
            $table->text('explanation_summary')->nullable();
            $table->string('status', 20)->default('active'); // active, expired, overridden
            $table->text('abstain_reason')->nullable();
            $table->timestamps();

            $table->unique(['invoice_id', 'model_version', 'feature_as_of'], 'inv_pred_idem_uq');
            $table->index('model_version', 'inv_pred_model_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payment_predictions');
    }
};
