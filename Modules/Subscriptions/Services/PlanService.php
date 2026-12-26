<?php

namespace Modules\Subscriptions\Services;

use Illuminate\Database\QueryException;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Exceptions\PlanCodeConflictException;
use Modules\Subscriptions\Models\Plan;

class PlanService
{
    /**
     * @param array{code: string, name: string, description?: string|null} $data
     */
    public function create(array $data): Plan
    {
        $code = strtoupper(trim($data['code']));

        if (Plan::query()->where('code', $code)->exists()) {
            throw new PlanCodeConflictException();
        }

        $plan = new Plan();
        $plan->code = $code;
        $plan->name = trim($data['name']);

        $description = isset($data['description'])
            ? trim($data['description'])
            : null;

        $plan->description = $description === '' ? null : $description;
        $plan->status = PlanStatus::Draft;

        try {
            $plan->save();
        } catch (QueryException $exception) {
            // Re-check the business key to identify a concurrent unique-code insert.
            if (Plan::query()->where('code', $code)->exists()) {
                throw new PlanCodeConflictException();
            }

            throw $exception;
        }

        return $plan->refresh();
    }
}
