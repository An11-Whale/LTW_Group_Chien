<?php

namespace Modules\\Subscriptions\\Http\\Controllers;

use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Validator;
use Illuminate\\Validation\\Rule;
use Modules\\Subscriptions\\Enums\\PlanStatus;
use Modules\\Subscriptions\\Http\\Requests\\StorePlanRequest;
use Modules\\Subscriptions\\Services\\PlanService;

class PlanController
{
    public function store(StorePlanRequest $request, PlanService $service): JsonResponse
    {
        $createdBy = $request->user()?->getAuthIdentifier();
        $plan = $service->create(
            $request->validated(),
            $createdBy === null ? null : (int) $createdBy
        );

        return response()->json(['data' => $plan], 201);
    }

    public function index(Request $request, PlanService $service): JsonResponse
    {
        $filters = Validator::make($request->query(), [
            'q' => ['sometimes', 'nullable', 'string', 'max:150'],
            'status' => [
                'sometimes',
                'nullable',
                Rule::in(array_map(
                    static fn (PlanStatus $status): string => $status->value,
                    PlanStatus::cases()
                )),
            ],
            'sort' => ['sometimes', 'string', Rule::in(['code', 'name', 'created_at'])],
            'direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ])->validate();

        $plans = $service->paginate($filters);

        return response()->json([
            'data' => $plans->items(),
            'meta' => [
                'current_page' => $plans->currentPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
                'last_page' => $plans->lastPage(),
            ],
        ]);
    }

    public function show(int $id, PlanService $service): JsonResponse
    {
        $plan = $service->findOrFail($id);

        return response()->json(['data' => $plan]);
    }
}
