<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Subscriptions\Http\Requests\SubmitPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\ApprovePlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RejectPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RetirePlanVersionRequest;
use Modules\Subscriptions\Models\SubPlanApproval;
use Modules\Subscriptions\Services\ApprovalService;

class ApprovalController
{
    public function __construct(
        private ApprovalService $approvalService
    ) {}

    /**
     * Submit một phiên bản gói dịch vụ.
     */
    public function submit(
        SubmitPlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $approval = $this->approvalService->submit(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $request->validated('idempotency_key')
        );

        return $this->successResponse($approval);
    }

    /**
     * Approve một phiên bản gói dịch vụ.
     */
    public function approve(
        ApprovePlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $approval = $this->approvalService->approve(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $request->validated('idempotency_key')
        );

        return $this->successResponse($approval);
    }

    /**
     * Reject một phiên bản gói dịch vụ.
     */
    public function reject(
        RejectPlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $approval = $this->approvalService->reject(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $request->validated('idempotency_key'),
            $request->validated('reason')
        );

        return $this->successResponse($approval);
    }

    /**
     * Retire một phiên bản gói dịch vụ.
     */
    public function retire(
        RetirePlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $approval = $this->approvalService->retire(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $request->validated('idempotency_key'),
            $request->validated('reason')
        );

        return $this->successResponse($approval);
    }

    /**
     * Định dạng kết quả trả về.
     */
    private function successResponse(
        SubPlanApproval $approval
    ): JsonResponse {
        return response()->json([
            'data' => [
                'id' => $approval->id,
                'plan_version_id' => $approval->plan_version_id,
                'action' => $approval->action->value,
                'from_status' => $approval->from_status->value,
                'to_status' => $approval->to_status->value,
                'actor_id' => $approval->actor_id,
                'reason' => $approval->reason,
                'created_at' => $approval->created_at?->toISOString(),
            ],
        ]);
    }
}