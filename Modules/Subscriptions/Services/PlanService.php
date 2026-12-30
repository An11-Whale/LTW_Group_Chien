<?php

namespace Modules\Subscriptions\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Exceptions\PlanCodeConflictException;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Repositories\PlanRepository;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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
        public function update(int $id, array $data, ?int $actorId = null): Plan
    {
        return DB::transaction(function () use ($id, $data, $actorId): Plan {
            $plan = $this->plans->findForUpdateOrFail($id);

            if ($plan->status === PlanStatus::Retired) {
                throw new RuntimeException('INVALID_STATE_TRANSITION', 409);
            }

            if ((int) $data['expected_revision'] !== (int) $plan->revision) {
                throw new RuntimeException('REVISION_CONFLICT', 409);
            }

            $before = $plan->toArray();

            if (array_key_exists('name', $data)) {
                $plan->name = trim((string) $data['name']);
            }
            if (array_key_exists('description', $data)) {
                $desc = $data['description'] !== null ? trim((string) $data['description']) : null;
                $plan->description = $desc === '' ? null : $desc;
            }

            $plan->updated_by = $actorId;
            $plan->revision = $plan->revision + 1;
            $plan->save();

            $this->recordAudit($plan->id, 'updated', $before, $plan->toArray(), null, $actorId);

            return $plan->refresh();
        });
    }

    public function retire(int $id, array $data, ?int $actorId = null): Plan
    {
        return DB::transaction(function () use ($id, $data, $actorId): Plan {
            $plan = $this->plans->findForUpdateOrFail($id);

            if ($plan->status === PlanStatus::Retired) {
                throw new RuntimeException('INVALID_STATE_TRANSITION', 409);
            }

            if ((int) $data['expected_revision'] !== (int) $plan->revision) {
                throw new RuntimeException('REVISION_CONFLICT', 409);
            }

            $before = $plan->toArray();
            $plan->status = PlanStatus::Retired;
            $plan->updated_by = $actorId;
            $plan->revision = $plan->revision + 1;
            $plan->save();

            $this->recordAudit(
                $plan->id,
                'retired',
                $before,
                $plan->toArray(),
                $data['reason'] ?? null,
                $actorId
            );

            return $plan->refresh();
        });
    }

    private function recordAudit(
        int $entityId,
        string $action,
        ?array $before,
        array $after,
        ?string $reason,
        ?int $actorId
    ): void {
        DB::table('sub_audits')->insert([
            'entity_type' => 'sub_plan',
            'entity_id' => $entityId,
            'action' => $action,
            'before_state' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_state' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'reason' => $reason,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}
