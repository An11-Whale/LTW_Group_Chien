<?php

namespace Modules\Subscriptions\Repositories;

use Illuminate\Support\Facades\DB;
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
     * Update the lifecycle state of a plan version.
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
     * Update the active version pointer after publishing.
     */
    public function updateActiveVersion(
        int $planId,
        int $versionId
    ): int {
        return DB::table('sub_plans')
            ->where('id', $planId)
            ->update([
                'active_version_id' => $versionId,
                'revision' => DB::raw('revision + 1'),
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
}