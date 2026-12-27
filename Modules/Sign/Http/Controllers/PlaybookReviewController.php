<?php

namespace Modules\Sign\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Services\PlaybookReviewService;
use Modules\Sign\Services\SignDocumentService;

class PlaybookReviewController extends Controller
{
    public function __construct(
        private PlaybookReviewService $service,
        private SignDocumentService $documentService,
    ) {}

    public function index()
    {
        return view('sign::playbook-review.index');
    }

    // POST /modules/sign/ai/playbook-review/analyze
    public function analyze(Request $request): JsonResponse
    {
        $data = $request->validate([
            'document_id' => 'nullable|integer|min:1',
            'document_version' => 'nullable|integer|min:1',
            'checksum' => 'nullable|string|size:64',
            'route_version' => 'nullable|integer|min:1',
            'clause_text' => 'required|string|max:5000',
            'playbook_text' => 'required|string|max:5000',
            'contract_type' => 'nullable|string|max:100',
            'playbook_version' => 'nullable|string|max:50',
            'check_condition' => 'nullable|string|max:150',
        ]);

        $user = $request->user();
        $documentId = isset($data['document_id']) ? (int) $data['document_id'] : null;

        if ($documentId !== null) {
            $doc = SignDocument::findOrFail($documentId);
            Gate::forUser($user)->authorize('requestAiAnalysis', $doc);
            if (! empty($data['document_version']) && ! empty($data['checksum'])) {
                $this->documentService->assertSnapshotValid(
                    $user,
                    $doc->id,
                    (int) $data['document_version'],
                    (string) $data['checksum'],
                    isset($data['route_version']) ? (int) $data['route_version'] : null,
                );
            }
        }

        $payload = [
            'clause_text' => $data['clause_text'],
            'playbook_text' => $data['playbook_text'],
            'contract_type' => $data['contract_type'] ?? 'service',
            'playbook_version' => $data['playbook_version'] ?? 'v1.0',
            'check_condition' => $data['check_condition'] ?? 'general',
        ];

        $jobId = (string) Str::uuid();
        $prediction = $this->service->analyze($payload);
        $record = [
            'job_id' => $jobId,
            'user_id' => $user?->id,
            'document_id' => $documentId,
            'status' => ($prediction['status'] ?? 'ok') === 'model_down' ? 'failed' : 'pending_review',
            'input' => $payload,
            'result' => $prediction,
            'decision' => null,
            'created_at' => now()->toIso8601String(),
        ];
        Cache::put("sig_ai02_{$jobId}", $record, now()->addHours(24));

        return response()->json($record);
    }

    // GET /modules/sign/ai/playbook-review/{jobId}
    public function show(Request $request, string $jobId): JsonResponse
    {
        $record = Cache::get("sig_ai02_{$jobId}");
        if (! $record) {
            return response()->json(['message' => 'Job not found'], 404);
        }
        $this->authorizeJobOwner($request, $record);

        return response()->json($record);
    }

    // POST /modules/sign/ai/playbook-review/{jobId}/accept
    public function accept(Request $request, string $jobId): JsonResponse
    {
        return $this->decide($request, $jobId, 'accepted');
    }

    // POST /modules/sign/ai/playbook-review/{jobId}/reject
    public function reject(Request $request, string $jobId): JsonResponse
    {
        return $this->decide($request, $jobId, 'rejected');
    }

    private function decide(Request $request, string $jobId, string $decision): JsonResponse
    {
        $record = Cache::get("sig_ai02_{$jobId}");
        if (! $record) {
            return response()->json(['message' => 'Job not found'], 404);
        }
        $this->authorizeJobOwner($request, $record);

        if (! empty($record['document_id'])) {
            $doc = SignDocument::findOrFail((int) $record['document_id']);
            Gate::forUser($request->user())->authorize('reviewAiProposal', $doc);
        }

        $record['status'] = $decision;
        $record['decision'] = [
            'action' => $decision,
            'note' => (string) $request->input('note', ''),
            'decided_by' => optional($request->user())->id ?? 'reviewer',
            'decided_at' => now()->toIso8601String(),
        ];
        Cache::put("sig_ai02_{$jobId}", $record, now()->addHours(24));

        return response()->json($record);
    }

    private function authorizeJobOwner(Request $request, array $record): void
    {
        $user = $request->user();
        if (($user?->is_super_admin ?? false) === true) {
            return;
        }
        if (isset($record['user_id']) && (int) $record['user_id'] !== (int) ($user?->id ?? 0)) {
            abort(403, 'Forbidden');
        }
    }
}
