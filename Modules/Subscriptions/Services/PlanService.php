<?php

namespace Modules\\Subscriptions\\Services;

use Illuminate\\Database\\QueryException;
use Illuminate\\Contracts\\Pagination\\LengthAwarePaginator;
use Modules\\Subscriptions\\Enums\\PlanStatus;
use Modules\\Subscriptions\\Exceptions\\PlanCodeConflictException;
use Modules\\Subscriptions\\Models\\Plan;
use Modules\\Subscriptions\\Repositories\\PlanRepository;

class PlanService
{
    public function __construct(
        private readonly PlanRepository $plans
    ) {
    }

    /**
     * @param array{code: string, name: string, description?: string|null} $data
     */
    public function create(array $data, ?int $createdBy = null): Plan
    {
        $code = strtoupper(trim($data['code']));

        if ($this->plans->existsByCode($code)) {
            throw new PlanCodeConflictException();
        }

        $description = isset($data['description'])
            ? trim($data['description'])
            : null;

        try {
            return $this->plans->create([
                'code' => $code,
                'name' => trim($data['name']),
                'description' => $description === '' ? null : $description,
                'status' => PlanStatus::Draft,
                'revision' => 1,
                'created_by' => $createdBy,
            ]);
        } catch (QueryException $exception) {
            if ($this->isCodeUniqueViolation($exception)) {
                throw new PlanCodeConflictException();
            }

            throw $exception;
        }
    }

    /**
     * @param array{q?: string|null, status?: string|null, sort?: string, direction?: string, per_page?: int} $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->plans->paginate($filters);
    }

    public function findOrFail(int $id): Plan
    {
        return $this->plans->findOrFail($id);
    }

    private function isCodeUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            && str_contains($message, 'sub_plans_code_unique');
    }
}
