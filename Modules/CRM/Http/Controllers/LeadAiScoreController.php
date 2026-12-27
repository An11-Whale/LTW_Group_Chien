<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Modules\CRM\Http\Requests\DecideAiPredictionRequest;
use Modules\CRM\Http\Requests\RequestAiScoreRequest;
use Modules\CRM\Models\Lead;

class LeadAiScoreController
{
    public function score(RequestAiScoreRequest $request, string $lead): RedirectResponse|JsonResponse
    {
        if (Schema::hasTable('crm_leads')) {
            Lead::query()->visibleTo($request->user())->findOrFail($lead);
        }

        $validated = $request->validated();
        $message = 'Yêu cầu chấm xác suất CRM-AI-01 đã qua kiểm tra whitelist (Tuần 1 G0 skeleton). Tích hợp Queue Job TV4 sẽ hoàn thiện ở Tuần 4 (G3).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'g0_skeleton',
                'message' => $message,
                'meta' => [
                    'lead' => $lead,
                    'subject_version' => $validated['subject_version'],
                ],
            ], 501);
        }

        return back()->with('status', $message);
    }

    public function decide(DecideAiPredictionRequest $request, string $prediction): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $message = 'Quyết định gợi ý AI đã qua kiểm tra whitelist (Tuần 1 G0 skeleton). Lưu vết quyết định & chống chấp nhận đồng thời (409) sẽ hoàn thiện ở Tuần 4 (G3).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'g0_skeleton',
                'message' => $message,
                'meta' => [
                    'prediction' => $prediction,
                    'decision' => $validated['decision'],
                ],
            ], 501);
        }

        return back()->with('status', $message);
    }
}
