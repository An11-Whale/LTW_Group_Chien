<?php

namespace Modules\Subscriptions\Repositories;

use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Models\SubPlanApproval;

class PlanApprovalRepository
{
    /**
     * Lock a plan before processing approval actions.
     */
    public function lockPlan(int $planId): ?object
    {
        return DB::table('sub_plans')
            ->where('id', $planId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Lock a version and verify that it belongs to the given plan.
     */
    public function lockVersion(
        int $planId,
        int $versionId
    ): ?object {
        return DB::table('sub_plan_versions')
            ->where('id', $versionId)
            ->where('plan_id', $planId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Find approval history by its idempotency key.
     */
    public function findByIdempotencyKey(
        string $idempotencyKey
    ): ?SubPlanApproval {
        return SubPlanApproval::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    /**
     * Update a version using optimistic locking.
     */
    public function updateVersion(
        int $planId,
        int $versionId,
        string $currentStatus,
        int $expectedRevision,
        array $updates
    ): int {
        return DB::table('sub_plan_versions')
            ->where('id', $versionId)
            ->where('plan_id', $planId)
            ->where('status', $currentStatus)
            ->where('revision', $expectedRevision)
            ->update($updates);
    }

    /**
     * Set the published version as the active version of its plan.
     */
    public function updateActiveVersion(
        int $planId,
        int $versionId,
        int $actorId
    ): int {
        return DB::table('sub_plans')
            ->where('id', $planId)
            ->where('status', '!=', PlanStatus::Retired->value)
            ->update([
                'status' => PlanStatus::Active->value,
                'active_version_id' => $versionId,
                'revision' => DB::raw('revision + 1'),
                'updated_by' => $actorId,
                'updated_at' => now(),
            ]);
    }

    /**
     * Append an approval history record.
     */
    public function createHistory(
        array $attributes
    ): SubPlanApproval {
        return SubPlanApproval::query()->create($attributes);
    }

    /**
     * Append an audit record inside the caller's transaction.
     */
    public function createAudit(array $attributes): void
    {
        foreach (['before_state', 'after_state'] as $field) {
            if (is_array($attributes[$field] ?? null)) {
                $attributes[$field] = json_encode(
                    $attributes[$field],
                    JSON_THROW_ON_ERROR
                );
            }
        }

        DB::table('sub_audits')->insert($attributes);
    }
}
