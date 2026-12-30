<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Http\Requests\StorePlanRequest;
use Modules\Subscriptions\Services\PlanService;
use Modules\Subscriptions\Http\Requests\RetirePlanRequest;
use Modules\Subscriptions\Http\Requests\UpdatePlanRequest;
use RuntimeException;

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
        public function update(UpdatePlanRequest $request, int $id, PlanService $service): JsonResponse
    {
        try {
            $actorId = $request->user()?->getAuthIdentifier();
            $plan = $service->update(
                $id,
                $request->validated(),
                $actorId === null ? null : (int) $actorId
            );

            return response()->json(['data' => $plan]);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 409) {
                return response()->json([
                    'message' => $e->getMessage() === 'INVALID_STATE_TRANSITION'
                        ? 'Không thể chỉnh sửa gói đã ngừng bán.'
                        : 'Gói đã thay đổi bởi người dùng khác. Vui lòng tải lại.',
                    'error_code' => $e->getMessage(),
                    'errors' => (object) [],
                ], 409);
            }

            throw $e;
        }
    }

    public function retire(RetirePlanRequest $request, int $id, PlanService $service): JsonResponse
    {
        try {
            $actorId = $request->user()?->getAuthIdentifier();
            $plan = $service->retire(
                $id,
                $request->validated(),
                $actorId === null ? null : (int) $actorId
            );

            return response()->json(['data' => $plan]);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 409) {
                return response()->json([
                    'message' => $e->getMessage() === 'INVALID_STATE_TRANSITION'
                        ? 'Gói đã ở trạng thái ngừng bán.'
                        : 'Gói đã thay đổi bởi người dùng khác. Vui lòng tải lại.',
                    'error_code' => $e->getMessage(),
                    'errors' => (object) [],
                ], 409);
            }

            throw $e;
        }
    }
}
