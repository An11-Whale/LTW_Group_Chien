<?php

namespace Modules\Sign\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Sign\Models\SignEvidence;
use Modules\Sign\Services\EvidenceService;
use Modules\Sign\Services\WorkflowService;

class SignWorkflowController
{
    public function __construct(private WorkflowService $workflow) {}

    public function show(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id);

        return response()->json($this->workflow->state($id));
    }

    public function advance(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id, ownerOnly: true);

        return response()->json($this->workflow->advance($id, $request->user()->id));
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id, ownerOnly: true);

        return response()->json($this->workflow->complete($id, $request->user()->id));
    }

    public function expire(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id, ownerOnly: true);

        return response()->json($this->workflow->expire($id, $request->user()->id));
    }

    public function revoke(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id, ownerOnly: true);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return response()->json($this->workflow->revoke($id, $request->user()->id, $data['reason']));
    }

    public function evidence(Request $request, int $id): JsonResponse
    {
        $this->authorizeDocument($request, $id);
        $evidence = $this->intactEvidence($id);

        return response()->json([
            'final_status' => $evidence->final_status,
            'payload_sha256' => $evidence->payload_sha256,
            'documents_sync' => $evidence->documents_sync,
            'evidence' => json_decode($evidence->payload, true),
        ]);
    }

    public function result(Request $request, int $id)
    {
        $this->authorizeDocument($request, $id);
        $evidence = $this->intactEvidence($id);
        abort_unless($evidence->final_status === 'completed', 409, 'Hồ sơ không hoàn tất nên không có file kết quả.');

        $disk = Storage::disk(EvidenceService::DISK);
        abort_unless($disk->exists($evidence->result_path)
            && hash_equals($evidence->result_sha256, hash('sha256', $disk->get($evidence->result_path))),
            409, 'File kết quả bị thiếu hoặc đã thay đổi.');

        return $disk->download($evidence->result_path);
    }

    private function intactEvidence(int $id): SignEvidence
    {
        $evidence = SignEvidence::where('document_id', $id)->firstOrFail();
        abort_unless($evidence->isIntact(), 409, 'Bộ chứng cứ không còn toàn vẹn.');

        return $evidence;
    }

    /** Người tạo (hoặc Super Admin) được thao tác; người ký trong tuyến chỉ được xem. Người khác nhận 404. */
    private function authorizeDocument(Request $request, int $id, bool $ownerOnly = false): void
    {
        $user = $request->user();
        $userId = $user->id;
        $doc = DB::table('sign_documents')->find($id);
        abort_if(! $doc, 404);

        if (($user->is_super_admin ?? false) === true) {
            return;
        }

        $creatorId = $doc->created_by ?? $doc->owner_id ?? null;
        if ((int) $creatorId === (int) $userId) {
            return;
        }

        $inRoute = DB::table('sign_signers')
            ->join('sign_routes', function ($join) {
                $join->on('sign_routes.signer_id', '=', 'sign_signers.id')
                    ->on('sign_routes.document_id', '=', 'sign_signers.document_id');
            })
            ->where('sign_signers.document_id', $id)->where('sign_signers.user_id', $userId)->exists();
        abort_unless($inRoute, 404);
        abort_if($ownerOnly, 403);
    }
}
