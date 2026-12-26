<?php

namespace Modules\Subscriptions\Services;

use Illuminate\Database\QueryException;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Exceptions\PlanCodeConflictException;
use Modules\Subscriptions\Models\Plan;

class PlanService
{
    /**
     * Create a draft plan. Workflow-owned fields are assigned server-side.
     *
     * @param array{code: string, name: string, description?: string|null} $data
     */
    public function create(array $data, int $userId): Plan
    {
        $code = strtoupper(trim($data['code']));

        if (Plan::query()->where('code', $code)->exists()) {
            throw new PlanCodeConflictException();
        }

        $plan = new Plan();
        $plan->code = $code;
        $plan->name = trim($data['name']);
        $description = isset($data['description']) ? trim($data['description']) : null;
        $plan->description = $description === '' ? null : $description;
        $plan->status = PlanStatus::Draft;
        $plan->active_version_id = null;
        $plan->revision = 1;
        $plan->created_by = $userId;

        try {
            $plan->save();
        } catch (QueryException $exception) {
            // A concurrent request may pass the pre-check before another insert commits.
            // Confirm the business-key collision without depending on DB-specific error text.
            if (Plan::query()->where('code', $code)->exists()) {
                throw new PlanCodeConflictException();
            }

            throw $exception;
        }

        return $plan->refresh();
    }
}
