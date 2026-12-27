<?php

namespace Modules\Sign\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Sign\Services\DecisionService;
use Modules\Sign\Support\ApiResponse;

class SignDecisionController extends Controller
{
    public function __construct(protected DecisionService $decisionService)
    {
    }

    public function pending(Request $request): JsonResponse
    {
        $items = $this->decisionService->getPendingDocuments($request->user()->id);

        return ApiResponse::success($items, 'Pending documents retrieved');
    }

    public function signingView(Request $request, int $id)
    {
        $data = $this->decisionService->getSigningView($id, $request->user()->id);

        if ($request->is('api/*') || $request->wantsJson()) {
            return ApiResponse::success($data, 'Signing view retrieved');
        }

        return view('sign::signing.view', $data);
    }

    public function sign(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'checksum' => ['required', 'string', 'size:64'],
            'signature_note' => ['nullable', 'string', 'max:500'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key', (string) Str::uuid());

        $evidence = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'signature_note' => $validated['signature_note'] ?? null,
        ];

        $decision = $this->decisionService->sign(
            $id,
            $request->user()->id,
            $validated['checksum'],
            $idempotencyKey,
            $evidence
        );

        return ApiResponse::success($decision, 'Xác nhận ký thành công.');
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'checksum' => ['required', 'string', 'size:64'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key', (string) Str::uuid());

        $evidence = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $decision = $this->decisionService->reject(
            $id,
            $request->user()->id,
            $validated['reason'],
            $validated['checksum'],
            $idempotencyKey,
            $evidence
        );

        return ApiResponse::success($decision, 'Đã ghi nhận từ chối ký.');
    }

    public function decisions(Request $request, int $id): JsonResponse
    {
        $history = $this->decisionService->getHistory($id, $request->user());

        return ApiResponse::success($history, 'Decision history retrieved');
    }
}
