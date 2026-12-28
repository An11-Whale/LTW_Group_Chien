<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Modules\Subscriptions\Http\Requests\SubmitPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\ApprovePlanVersionRequest;
use Modules\Subscriptions\Http\Requests\RejectPlanVersionRequest;
use Modules\Subscriptions\Http\Requests\PublishPlanVersionRequest;
use Modules\Subscriptions\Models\SubPlanApproval;
use Modules\Subscriptions\Services\PlanApprovalService;

class PlanApprovalController
{
    public function __construct(
        private PlanApprovalService $approvalService
    ) {}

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
            (int) $data['expected_revision']
        );

        return $this->successResponse($approval, $plan);
    }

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
            (int) $data['expected_revision'],
            $data['reason'] ?? null
        );

        return $this->successResponse($approval, $plan);
    }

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
            (int) $data['expected_revision'],
            $data['reason']
        );

        return $this->successResponse($approval, $plan);
    }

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
            (int) $data['expected_revision'],
            $data['reason'] ?? null
        );

        return $this->successResponse($approval, $plan);
    }

    /**
     * Return the updated version and the corresponding approval history.
     */
    private function successResponse(
        SubPlanApproval $approval,
        int $planId
    ): JsonResponse {
        $version = DB::table('sub_plan_versions')
            ->where('id', $approval->plan_version_id)
            ->where('plan_id', $planId)
            ->first();

        abort_unless(
            $version !== null,
            404,
            'Không tìm thấy phiên bản sau thao tác Approval.'
        );

        return response()->json([
            'data' => [
                'id' => (int) $version->id,
                'plan_id' => (int) $version->plan_id,
                'version_no' => (int) $version->version_no,
                'status' => (string) $version->status,
                'revision' => (int) $version->revision,
                'price' => $version->price,
                'currency' => $version->currency,
                'billing_cycle' => $version->billing_cycle,
                'effective_from' => $version->effective_from,
                'effective_to' => $version->effective_to,
                'approved_by' => $version->approved_by === null
                    ? null
                    : (int) $version->approved_by,
                'approved_at' => $version->approved_at === null
                    ? null
                    : Carbon::parse($version->approved_at)->toISOString(),
                'published_at' => $version->published_at === null
                    ? null
                    : Carbon::parse($version->published_at)->toISOString(),
            ],
            'approval' => [
                'id' => (int) $approval->id,
                'action' => $approval->action->value,
                'from_status' => $approval->from_status->value,
                'to_status' => $approval->to_status->value,
                'acted_by' => (int) $approval->acted_by,
                'reason' => $approval->reason,
                'acted_at' => $approval->acted_at?->toISOString(),
            ],
        ]);
    }
}