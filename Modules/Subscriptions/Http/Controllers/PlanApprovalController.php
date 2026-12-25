<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Http\Requests\SubmitPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\ApprovePlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RejectPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RetirePlanVersionRequest;
use Modules\Subscriptions\Http\Requests\PublishPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RevisePlanVersionRequest;
use Modules\Subscriptions\Models\SubPlanApproval;
use Modules\Subscriptions\Services\PlanApprovalService;

class PlanApprovalController
{
    public function __construct(
        private PlanApprovalService $approvalService
    ) {}

    /**
     * Submit a draft version for approval.
     */
    public function submit(
        SubmitPlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->submit(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision']
        );

        return $this->successResponse($approval);
    }

    /**
     * Approve a pending version.
     */
    public function approve(
        ApprovePlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->approve(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision'],
            $data['reason'] ?? null
        );

        return $this->successResponse($approval);
    }

    /**
     * Reject a pending version.
     */
    public function reject(
        RejectPlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->reject(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision'],
            $data['reason']
        );

        return $this->successResponse($approval);
    }

    /**
     * Reopen a rejected version for revision.
     */
    public function revise(
        RevisePlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->revise(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision'],
            $data['reason']
        );

        return $this->successResponse($approval);
    }

    /**
     * Publish an approved version.
     */
    public function publish(
        PublishPlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->publish(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision'],
            $data['reason'] ?? null
        );

        return $this->successResponse($approval);
    }

    /**
     * Retire a non-active published version.
     */
    public function retire(
        RetirePlanVersionRequest $request,
        int $plan,
        int $version
    ): JsonResponse {
        $data = $request->validated();

        $approval = $this->approvalService->retire(
            $plan,
            $version,
            (int) $request->user()->getAuthIdentifier(),
            $data['idempotency_key'],
            (int) $data['revision'],
            $data['reason'] ?? null
        );

        return $this->successResponse($approval);
    }

    /**
     * Format the Approval history response.
     */
    private function successResponse(
        SubPlanApproval $approval
    ): JsonResponse {
        $currentRevision = DB::table('sub_plan_versions')
            ->where('id', $approval->plan_version_id)
            ->value('revision');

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
                'current_revision' => $currentRevision,
            ],
        ]);
    }
}