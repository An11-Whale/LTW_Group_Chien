<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRM core schema (Week 1 / Gate G0).
 *
 * Portable across MySQL, PostgreSQL, and SQL Server:
 * - No vendor-specific ENUM or raw SQL types.
 * - Explicit names for all unique keys and indexes.
 * - restrictOnDelete() on all foreign keys to avoid SQL Server multiple cascade path errors.
 * - Unique constraints only on non-nullable columns.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('crm_customers', function (Blueprint $t): void {
            $t->id();
            $t->string('customer_code', 50)->unique('crm_customers_code_unique');
            $t->string('name', 200);
            $t->string('company_name', 200)->nullable();
            $t->string('email', 255)->nullable();
            $t->string('normalized_email', 255)->nullable()->index('crm_customers_norm_email_idx');
            $t->string('phone', 50)->nullable();
            $t->string('normalized_phone', 32)->nullable()->index('crm_customers_norm_phone_idx');
            $t->text('address')->nullable();
            $t->string('consent_status', 30)->default('unknown');
            $t->timestamp('consent_updated_at')->nullable();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('team_code', 64)->index('crm_customers_team_idx');
            $t->string('status', 30)->default('active')->index('crm_customers_status_idx');
            $t->unsignedBigInteger('merged_into_customer_id')->nullable()->index('crm_customers_merged_into_idx');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->foreign('merged_into_customer_id', 'crm_customers_merged_into_fk')
                ->references('id')->on('crm_customers')->restrictOnDelete();
        });

        Schema::create('crm_leads', function (Blueprint $t): void {
            $t->id();
            $t->string('lead_code', 50)->unique('crm_leads_code_unique');
            $t->string('idempotency_key', 100)->unique('crm_leads_idempotency_unique');
            $t->string('source', 80)->index('crm_leads_source_idx');
            $t->string('source_external_id', 120)->nullable();
            $t->string('name', 200);
            $t->string('company_name', 200)->nullable();
            $t->string('email', 255)->nullable();
            $t->string('normalized_email', 255)->nullable()->index('crm_leads_norm_email_idx');
            $t->string('phone', 50)->nullable();
            $t->string('normalized_phone', 32)->nullable()->index('crm_leads_norm_phone_idx');
            $t->text('address')->nullable();
            $t->string('industry', 100)->nullable();
            $t->string('need_type', 100)->nullable();
            $t->text('need_summary')->nullable();
            $t->decimal('completeness_score', 5, 2)->default(0);
            $t->string('consent_status', 30)->default('unknown');
            $t->string('status', 30)->default('new')->index('crm_leads_status_idx');
            $t->string('duplicate_review_status', 30)->default('clear');
            $t->text('disqualification_reason')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('team_code', 64)->index('crm_leads_team_idx');
            $t->timestamp('first_contact_due_at')->nullable();
            $t->foreignId('converted_customer_id')->nullable()->constrained('crm_customers')->restrictOnDelete();
            $t->timestamp('converted_at')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->index(['source', 'source_external_id'], 'crm_leads_source_ext_idx');
        });

        Schema::create('crm_opportunities', function (Blueprint $t): void {
            $t->id();
            $t->string('opportunity_code', 50)->unique('crm_opps_code_unique');
            $t->string('idempotency_key', 100)->unique('crm_opps_idempotency_unique');
            $t->foreignId('lead_id')->nullable()->constrained('crm_leads')->restrictOnDelete();
            $t->foreignId('customer_id')->constrained('crm_customers')->restrictOnDelete();
            $t->string('title', 200);
            $t->text('need_summary')->nullable();
            $t->string('stage', 40)->default('discovery')->index('crm_opps_stage_idx');
            $t->unsignedSmallInteger('probability')->default(0);
            $t->decimal('expected_value', 15, 2)->default(0);
            $t->string('currency', 10)->default('VND');
            $t->date('expected_close_date')->nullable();
            $t->text('outcome_reason')->nullable();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('team_code', 64)->index('crm_opps_team_idx');
            $t->text('next_step')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedInteger('reopened_count')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });

        Schema::create('crm_opportunity_stage_logs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('opportunity_id')->constrained('crm_opportunities')->restrictOnDelete();
            $t->string('from_stage', 40)->nullable();
            $t->string('to_stage', 40);
            $t->unsignedInteger('from_version');
            $t->unsignedInteger('to_version');
            $t->decimal('expected_value_snapshot', 15, 2)->default(0);
            $t->text('evidence_reason')->nullable();
            $t->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('changed_at');

            $t->index(['opportunity_id', 'changed_at'], 'crm_opp_stage_logs_opp_time_idx');
        });

        Schema::create('crm_activities', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('customer_id')->constrained('crm_customers')->restrictOnDelete();
            $t->foreignId('opportunity_id')->nullable()->constrained('crm_opportunities')->restrictOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained('crm_leads')->restrictOnDelete();
            $t->string('activity_type', 40)->index('crm_activities_type_idx');
            $t->string('subject', 200);
            $t->text('description')->nullable();
            $t->timestamp('due_at')->index('crm_activities_due_idx');
            $t->string('timezone', 64)->default('Asia/Ho_Chi_Minh');
            $t->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('delegated_from_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('delegation_reason')->nullable();
            $t->string('team_code', 64)->index('crm_activities_team_idx');
            $t->boolean('is_private')->default(false);
            $t->string('status', 30)->default('scheduled')->index('crm_activities_status_idx');
            $t->text('outcome')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->string('reminder_key', 100)->unique('crm_activities_reminder_unique');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->index(['assignee_id', 'due_at'], 'crm_activities_assignee_due_idx');
        });

        Schema::create('crm_sales_handoffs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('opportunity_id')->constrained('crm_opportunities')->restrictOnDelete();
            $t->foreignId('customer_id')->constrained('crm_customers')->restrictOnDelete();
            $t->string('idempotency_key', 100)->unique('crm_handoffs_idempotency_unique');
            $t->unsignedInteger('payload_version')->default(1);
            $t->json('payload_snapshot');
            $t->string('status', 30)->default('pending')->index('crm_handoffs_status_idx');
            $t->string('sales_quote_ref', 100)->nullable();
            $t->text('error_message')->nullable();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('crm_merge_proposals', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('target_customer_id')->constrained('crm_customers')->restrictOnDelete();
            $t->foreignId('duplicate_customer_id')->constrained('crm_customers')->restrictOnDelete();
            $t->string('idempotency_key', 100)->unique('crm_merges_idempotency_unique');
            $t->string('status', 30)->default('preview')->index('crm_merges_status_idx');
            $t->boolean('has_conflicting_transactions')->default(false);
            $t->json('preview_snapshot');
            $t->json('evidence_summary')->nullable();
            $t->foreignId('proposed_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('review_reason')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('merged_at')->nullable();
            $t->unsignedInteger('target_version_snapshot');
            $t->unsignedInteger('duplicate_version_snapshot');
            $t->timestamps();
        });

        Schema::create('crm_ai_predictions', function (Blueprint $t): void {
            $t->id();
            $t->string('task_code', 20)->index('crm_ai_pred_task_idx');
            $t->string('subject_type', 40);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedInteger('subject_version');
            $t->string('idempotency_key', 100)->unique('crm_ai_pred_idempotency_unique');
            $t->string('status', 20)->default('requested')->index('crm_ai_pred_status_idx');
            $t->timestamp('cutoff_at');
            $t->json('input_snapshot');
            $t->string('input_hash', 64);
            $t->string('model_version', 80)->nullable();
            $t->string('checkpoint_sha256', 64)->nullable();
            $t->string('schema_version', 40)->default('1.0');
            $t->json('output_payload')->nullable();
            $t->decimal('confidence', 6, 4)->nullable();
            $t->text('abstain_reason')->nullable();
            $t->string('error_code', 60)->nullable();
            $t->text('error_message')->nullable();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('decision_reason')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->string('expired_reason', 120)->nullable();
            $t->timestamp('queued_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();

            $t->index(['subject_type', 'subject_id', 'task_code'], 'crm_ai_pred_subject_task_idx');
        });

        Schema::create('crm_audit_logs', function (Blueprint $t): void {
            $t->id();
            $t->string('entity_type', 60);
            $t->unsignedBigInteger('entity_id');
            $t->string('action', 60);
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('team_code', 64)->nullable();
            $t->json('before_state')->nullable();
            $t->json('after_state')->nullable();
            $t->text('reason')->nullable();
            $t->string('request_id', 64)->nullable();
            $t->timestamp('created_at');

            $t->index(['entity_type', 'entity_id'], 'crm_audit_entity_idx');
            $t->index(['actor_id', 'created_at'], 'crm_audit_actor_time_idx');
        });
    }

    public function down(): void
    {
        foreach ([
            'crm_audit_logs',
            'crm_ai_predictions',
            'crm_merge_proposals',
            'crm_sales_handoffs',
            'crm_activities',
            'crm_opportunity_stage_logs',
            'crm_opportunities',
            'crm_leads',
            'crm_customers',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
