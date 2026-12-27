<?php

namespace Modules\Sign\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignDecision;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignRoute;

class DecisionService
{
    public function __construct(
        private readonly SignFileStorageService $storage,
        private readonly SignAuditService $audit,
    ) {
    }

    public function getPendingDocuments(int $userId)
    {
        return Signer::with(['document', 'route'])
            ->where('user_id', $userId)
            ->where('signing_status', Signer::STATUS_READY)
            ->where('verification_status', Signer::VERIFY_VERIFIED)
            ->whereNotNull('verified_at')
            ->whereHas('document', function ($q): void {
                $q->whereIn('status', [SignDocument::STATUS_PENDING, SignDocument::STATUS_IN_PROGRESS])
                    ->where(function ($exp): void {
                        $exp->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->orderBy('sequence')
            ->get();
    }

    public function getSigningView(int $documentId, int $userId): array
    {
        $document = SignDocument::with(['signers', 'routes'])->find($documentId);
        if (! $document) {
            throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
        }

        $signer = $this->findAuthorizedSigner($documentId, $userId);
        $this->ensureValidTurnAndStatus($document, $signer);
        $this->storage->verifyIntegrity($document);

        return [
            'document' => $document,
            'signer' => $signer,
            'checksum' => $document->checksum,
        ];
    }

    public function sign(
        int $documentId,
        int $userId,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence = []
    ): SignDecision {
        return $this->recordDecision(
            $documentId,
            $userId,
            'signed',
            null,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        );
    }

    public function reject(
        int $documentId,
        int $userId,
        string $reason,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence = []
    ): SignDecision {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Vui lòng nhập lý do từ chối ký.',
            ]);
        }

        return $this->recordDecision(
            $documentId,
            $userId,
            'rejected',
            $reason,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        );
    }

    public function getHistory(int $documentId, ?User $actor = null)
    {
        $document = SignDocument::find($documentId);
        if (! $document) {
            throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
        }

        if ($actor !== null && ! Gate::forUser($actor)->allows('view', $document)) {
            throw new SignDomainException('FORBIDDEN', 'Bạn không có quyền xem lịch sử quyết định của hồ sơ này.', 403);
        }

        return SignDecision::with('signer')
            ->where('document_id', $documentId)
            ->orderBy('decided_at', 'asc')
            ->get();
    }

    protected function recordDecision(
        int $documentId,
        int $userId,
        string $decisionType,
        ?string $reason,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence
    ): SignDecision {
        $decision = DB::transaction(function () use (
            $documentId,
            $userId,
            $decisionType,
            $reason,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        ): SignDecision {
            $document = SignDocument::where('id', $documentId)->lockForUpdate()->first();
            if (! $document) {
                throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
            }

            $signer = Signer::where('document_id', $documentId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (! $signer) {
                throw new SignDomainException('FORBIDDEN', 'Bạn không có quyền ký hồ sơ này.', 403);
            }

            $existingByKey = SignDecision::where('idempotency_key', $idempotencyKey)->first();
            if ($existingByKey) {
                if ((int) $existingByKey->document_id !== (int) $document->id
                    || (int) $existingByKey->signer_id !== (int) $signer->id
                    || $existingByKey->decision !== $decisionType) {
                    throw new SignDomainException(
                        'IDEMPOTENCY_CONFLICT',
                        'Idempotency key has already been used for a different decision.',
                        409
                    );
                }

                return $existingByKey;
            }

            $existingDecision = SignDecision::where('document_id', $documentId)
                ->where('signer_id', $signer->id)
                ->first();
            if ($existingDecision) {
                throw new SignDomainException('INVALID_STATE_TRANSITION', 'Bạn đã đưa ra quyết định cho hồ sơ này trước đó.', 409);
            }

            $this->ensureValidTurnAndStatus($document, $signer);
            $this->verifyChecksum($document, $clientChecksum);

            $now = now();
            $decision = SignDecision::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'decision' => $decisionType,
                'reason' => $reason,
                'checksum' => $document->checksum,
                'idempotency_key' => $idempotencyKey,
                'evidence' => array_merge($evidence, [
                    'document_version' => $document->document_version,
                    'recorded_at_utc' => $now->toIso8601String(),
                ]),
                'decided_at' => $now,
            ]);

            $signer->update([
                'signing_status' => $decisionType,
                'signed_at' => $now,
            ]);

            SignRoute::where('document_id', $document->id)
                ->where('signer_id', $signer->id)
                ->update([
                    'status' => $decisionType,
                    'completed_at' => $now,
                ]);

            $this->audit->log(
                document: $document,
                event: 'decision.'.$decisionType,
                actorId: $userId,
                signerId: $signer->id,
                fromStatus: $document->status,
                toStatus: $document->status,
                metadata: array_filter([
                    'decision' => $decisionType,
                    'reason' => $reason,
                ], static fn ($v) => $v !== null),
            );

            return $decision;
        });

        // Sau khi commit quyết định, đồng bộ chuyển lượt / đóng hồ sơ qua WorkflowService (TV3).
        app(WorkflowService::class)->advance($documentId, $userId);

        return $decision;
    }

    protected function findAuthorizedSigner(int $documentId, int $userId): Signer
    {
        $signer = Signer::where('document_id', $documentId)
            ->where('user_id', $userId)
            ->first();

        if (! $signer) {
            throw new SignDomainException('FORBIDDEN', 'Bạn không có trong danh sách người ký của hồ sơ này.', 403);
        }

        return $signer;
    }

    protected function ensureValidTurnAndStatus(SignDocument $document, Signer $signer): void
    {
        if (! in_array($document->status, [SignDocument::STATUS_PENDING, SignDocument::STATUS_IN_PROGRESS], true)) {
            throw new SignDomainException('INVALID_STATE_TRANSITION', 'Hồ sơ không ở trạng thái chờ ký.', 409);
        }

        if ($document->expires_at && now()->greaterThan($document->expires_at)) {
            throw new SignDomainException('TOKEN_EXPIRED', 'Hồ sơ đã hết hạn ký.', 410);
        }

        if ($signer->verification_status !== Signer::VERIFY_VERIFIED || is_null($signer->verified_at)) {
            throw new SignDomainException('FORBIDDEN', 'Bạn cần xác minh lời mời ký trước khi thực hiện.', 403);
        }

        if ($signer->signing_status !== Signer::STATUS_READY) {
            throw new SignDomainException('INVALID_STATE_TRANSITION', 'Lượt ký của bạn không còn hiệu lực.', 409);
        }

        if ($document->route_type === SignDocument::ROUTE_SEQUENTIAL) {
            $blocked = Signer::where('document_id', $document->id)
                ->where('sequence', '<', $signer->sequence)
                ->where('signing_status', '!=', Signer::STATUS_SIGNED)
                ->exists();

            if ($blocked) {
                throw new SignDomainException('OUT_OF_TURN', 'Chưa đến lượt ký của bạn.', 409);
            }
        }
    }

    protected function verifyChecksum(SignDocument $document, string $clientChecksum): void
    {
        if (! hash_equals(strtolower((string) $document->checksum), strtolower($clientChecksum))) {
            throw new SignDomainException('VALIDATION_ERROR', 'Checksum tài liệu không khớp với bản gốc.', 422);
        }

        $this->storage->verifyIntegrity($document);
    }
}
