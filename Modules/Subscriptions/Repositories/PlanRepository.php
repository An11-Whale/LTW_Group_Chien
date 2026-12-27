<?php

namespace Modules\\Subscriptions\\Repositories;

use Illuminate\\Contracts\\Pagination\\LengthAwarePaginator;
use Illuminate\\Database\\Eloquent\\Builder;
use Modules\\Subscriptions\\Models\\Plan;

class PlanRepository
{
    /**
     * Check whether a normalized plan code is already in use.
     */
    public function existsByCode(string $code): bool
    {
        return Plan::query()->where('code', $code)->exists();
    }

    /**
     * Persist a new plan with its system-managed attributes.
     *
     * @param array{code: string, name: string, description: string|null, status: mixed, revision: int, created_by: int|null} $attributes
     */
    public function create(array $attributes): Plan
    {
        $plan = new Plan();
        $plan->code = $attributes['code'];
        $plan->name = $attributes['name'];
        $plan->description = $attributes['description'];
        $plan->status = $attributes['status'];
        $plan->revision = $attributes['revision'];
        $plan->created_by = $attributes['created_by'];
        $plan->save();

        return $plan->refresh();
    }

    /**
     * Return a paginated and filtered list of plans.
     *
     * @param array{q?: string|null, status?: string|null, sort?: string, direction?: string, per_page?: int} $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Plan::query();

        if (! empty($filters['q'])) {
            $keyword = $filters['q'];
            $query->where(static function (Builder $builder) use ($keyword): void {
                $builder->where('code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    public function findOrFail(int $id): Plan
    {
        return Plan::query()->findOrFail($id);
    }
}
