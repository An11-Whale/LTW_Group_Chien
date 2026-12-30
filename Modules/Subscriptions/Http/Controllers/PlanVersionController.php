<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Subscriptions\Http\Requests\StorePlanVersionRequest;
use Modules\Subscriptions\Http\Requests\UpdatePlanVersionRequest;
use Modules\Subscriptions\Services\PlanVersionService;
use RuntimeException;

class PlanVersionController
{
    public function index(int $plan, PlanVersionService $service): JsonResponse
    {
        return response()->json([
            'data' => $service->listByPlan($plan),
        ]);
    }

    public function store(StorePlanVersionRequest $request, int $plan, PlanVersionService $service): JsonResponse
    {
        $actorId = $request->user()?->getAuthIdentifier();
        $result = $service->create($plan, $request->validated(), $actorId === null ? null : (int) $actorId);

        return response()->json(
            ['data' => $result['version']],
            $result['replayed'] ? 200 : 201
        );
    }

    public function update(
        UpdatePlanVersionRequest $request,
        int $plan,
        int $version,
        PlanVersionService $service
    ): JsonResponse {
        try {
            $actorId = $request->user()?->getAuthIdentifier();
            $updated = $service->update(
                $plan,
                $version,
                $request->validated(),
                $actorId === null ? null : (int) $actorId
            );

            return response()->json(['data' => $updated]);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 409) {
                $message = $e->getMessage() === 'VERSION_IMMUTABLE'
                    ? 'Chỉ được chỉnh sửa phiên bản ở trạng thái nháp.'
                    : 'Phiên bản đã thay đổi bởi người dùng khác. Vui lòng tải lại.';

                return response()->json([
                    'message' => $message,
                    'error_code' => $e->getMessage(),
                    'errors' => (object) [],
                ], 409);
            }

            throw $e;
        }
    }
}