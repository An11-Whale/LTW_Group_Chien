<?php

namespace Modules\\Subscriptions\\Services;

use Illuminate\\Database\\QueryException;
use Modules\\Subscriptions\\Enums\\PlanStatus;
use Modules\\Subscriptions\\Exceptions\\PlanCodeConflictException;
use Modules\\Subscriptions\\Models\\Plan;

class PlanService
{
    /**
     * @param array{code: string, name: string, description?: string|null} $data
     */
    public function create(array $data, ?int $createdBy = null): Plan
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
        $plan->revision = 1;
        $plan->created_by = $createdBy;

        try {
            $plan->save();
        } catch (QueryException $exception) {
            if ($this->isCodeUniqueViolation($exception)) {
                throw new PlanCodeConflictException();
            }

            throw $exception;
        }

        return $plan->refresh();
    }

    private function isCodeUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            && str_contains($message, 'sub_plans_code_unique');
    }
}
