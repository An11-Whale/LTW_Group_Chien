<?php

namespace Modules\Subscriptions\Repositories;

use Illuminate\Support\Collection;
use Modules\Subscriptions\Models\SubPlanVersion;

class PlanVersionRepository
{
    public function listByPlan(int $planId): Collection
    {
        return SubPlanVersion::query()
            ->with('entitlements')
            ->where('plan_id', $planId)
            ->orderByDesc('version_no')
            ->get();
    }

    public function findByPlanAndRequestKey(int $planId, string $requestKey): ?SubPlanVersion
    {
        return SubPlanVersion::query()
            ->with('entitlements')
            ->where('plan_id', $planId)
            ->where('request_key', $requestKey)
            ->first();
    }

    public function findForPlanOrFail(int $planId, int $versionId, bool $lock = false): SubPlanVersion
    {
        $query = SubPlanVersion::query()
            ->with('entitlements')
            ->where('plan_id', $planId)
            ->where('id', $versionId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    public function nextVersionNo(int $planId): int
    {
        return ((int) SubPlanVersion::query()
            ->where('plan_id', $planId)
            ->max('version_no')) + 1;
    }
}