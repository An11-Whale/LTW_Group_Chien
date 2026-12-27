<?php

namespace Modules\Sign\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignInvitation;
use Modules\Sign\Models\SignRoute;

class SignInvitationService
{
    public function __construct(
        private readonly SignFileStorageService $storage,
        private readonly SignAuditService $audit,
    ) {
    }

    public function issue(
        User $actor,
        int $documentId,
        array $data = [],
        ?string $clientIdempotencyKey = null,
        ?Request $request = null,
    ): array {
        try {
            return DB::transaction(function () use ($actor, $documentId, $data, $clientIdempotencyKey, $request): array {
                $document = SignDocument::lockForUpdate()->find($documentId);

                if (! $document) {
                    throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
                }

                if (! Gate::forUser($actor)->allows('issueInvitations', $document)) {
                    throw new SignDomainException('FORBIDDEN', 'You do not have permission to issue invitations for this document.', 403);
                }

                if (! in_array($document->status, [SignDocument::STATUS_PENDING, SignDocument::STATUS_IN_PROGRESS], true)) {
                    throw new SignDomainException(
                        'INVALID_STATE_TRANSITION',
                        'Invitations can only be issued for published active documents.',
                        409
                    );
                }

                if ($document->expires_at !== null && $document->expires_at->isPast()) {
                    throw new SignDomainException('TOKEN_EXPIRED', 'Document signing deadline has expired.', 410);
                }

                $this->storage->verifyIntegrity($document);

                $signersQuery = Signer::where('document_id', $document->id)->lockForUpdate()->orderBy('sequence')->orderBy('id');
                $allSigners = $signersQuery->get();

                $requestedSignerIds = isset($data['signer_ids']) ? array_map('intval', $data['signer_ids']) : null;
                if ($requestedSignerIds !== null) {
                    $signers = $allSigners->whereIn('id', $requestedSignerIds)->values();
                    if ($signers->count() !== count($requestedSignerIds)) {
                        throw new SignDomainException(
                            'VALIDATION_ERROR',
                            'One or more signers do not belong to this document.',
                            422,
                            ['signer_ids' => ['Invalid signer_id for this document.']]
                        );
                    }
                } else {
                    $signers = $allSigners
                        ->whereIn('signing_status', [Signer::STATUS_PENDING, Signer::STATUS_READY])
                        ->values();
                }

                if ($signers->isEmpty()) {
                    throw new SignDomainException('INVALID_STATE_TRANSITION', 'No eligible signers found for invitation.', 409);
                }

                foreach ($signers as $signer) {
                    if (! in_array($signer->signing_status, [Signer::STATUS_PENDING, Signer::STATUS_READY], true)) {
                        throw new SignDomainException(
                            'INVALID_STATE_TRANSITION',
                            "Signer {$signer->id} is already in terminal status '{$signer->signing_status}'.",
                            409
                        );
                    }
                }

                $expiresAt = $this->resolveInvitationExpiry($document, $data);
                $maxAttempts = (int) config('sign_options.max_verify_attempts', 5);
                $batchKey = $clientIdempotencyKey ?: (string) Str::uuid();
                $issued = [];
                $anyReplayed = false;

                foreach ($signers as $signer) {
                    if ($clientIdempotencyKey !== null) {
                        $existing = SignInvitation::where('signer_id', $signer->id)
                            ->where('idempotency_key', $batchKey)
                            ->first();

                        if ($existing) {
                            $anyReplayed = true;
                            $issued[] = [
                                'invitation' => $existing,
                                'signer' => $signer,
                                'plain_token' => null,
                                'replayed' => true,
                            ];
                            continue;
                        }
                    }

                    $activePrevious = SignInvitation::where('document_id', $document->id)
                        ->where('signer_id', $signer->id)
                        ->whereNull('revoked_at')
                        ->whereNull('verified_at')
                        ->lockForUpdate()
                        ->get();

                    foreach ($activePrevious as $oldInvitation) {
                        $oldInvitation->update([
                            'revoked_at' => now(),
                            'revoked_reason' => 'reissued',
                        ]);

                        $this->audit->log(
                            document: $document,
                            event: 'invitation.revoked',
                            actorId: $actor->id,
                            signerId: $signer->id,
                            invitationId: $oldInvitation->id,
                            metadata: ['reason' => 'reissued'],
                            request: $request,
                        );
                    }

                    $plainToken = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $plainToken);

                    $invitation = SignInvitation::create([
                        'document_id' => $document->id,
                        'signer_id' => $signer->id,
                        'token_hash' => $tokenHash,
                        'verification_method' => $signer->verification_method ?: $document->verification_method,
                        'failed_attempts' => 0,
                        'max_attempts' => $maxAttempts,
                        'expires_at' => $expiresAt,
                        'issued_by' => $actor->id,
                        'idempotency_key' => $batchKey,
                    ]);

                    $this->audit->log(
                        document: $document,
                        event: 'invitation.issued',
                        actorId: $actor->id,
                        signerId: $signer->id,
                        invitationId: $invitation->id,
                        metadata: [
                            'expires_at' => $expiresAt->toIso8601String(),
                            'verification_method' => $invitation->verification_method,
                        ],
                        request: $request,
                    );

                    $issued[] = [
                        'invitation' => $invitation,
                        'signer' => $signer,
                        'plain_token' => $plainToken,
                        'replayed' => false,
                    ];
                }

                return [
                    'document' => $document,
                    'items' => $issued,
                    'replayed' => $anyReplayed,
                ];
            });
        } catch (SignDomainException $e) {
            if ($e->errorCode() === 'FILE_INTEGRITY_MISMATCH') {
                $this->recordIntegrityFailure($documentId, $actor->id, $request);
            }
            throw $e;
        }
    }

    public function verify(User $actor, string $plainToken, ?int $expectedDocumentId = null, ?Request $request = null): array
    {
        $tokenHash = hash('sha256', $plainToken);
        $lookup = SignInvitation::where('token_hash', $tokenHash)->first();

        if (! $lookup) {
            throw new SignDomainException('INVALID_TOKEN', 'Verification token is invalid.', 422);
        }

        $failureAudit = null;

        try {
            $result = DB::transaction(function () use ($actor, $lookup, $expectedDocumentId, $request, &$failureAudit): array {
                // Lock in parent -> child order (document -> signer -> invitation) to avoid deadlocks.
                $document = SignDocument::lockForUpdate()->find($lookup->document_id);
                if (! $document) {
                    throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
                }

                $signer = Signer::where('document_id', $document->id)->lockForUpdate()->find($lookup->signer_id);
                if (! $signer) {
                    throw new SignDomainException('NOT_FOUND', 'Signer record not found.', 404);
                }

                $invitation = SignInvitation::lockForUpdate()->find($lookup->id);
                if (! $invitation) {
                    throw new SignDomainException('INVALID_TOKEN', 'Verification token is invalid.', 422);
                }

                if ($expectedDocumentId !== null && (int) $expectedDocumentId !== (int) $document->id) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'document_mismatch'],
                        'increment_attempt' => true,
                    ];
                    throw new SignDomainException(
                        'SIGNER_IDENTITY_MISMATCH',
                        'Token does not belong to the requested document.',
                        403
                    );
                }

                if ((int) $signer->user_id !== (int) $actor->id) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'user_mismatch'],
                        'increment_attempt' => true,
                    ];
                    throw new SignDomainException(
                        'SIGNER_IDENTITY_MISMATCH',
                        'Authenticated user does not match the invited signer for this document.',
                        403
                    );
                }

                if ($invitation->isRevoked()) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'token_revoked'],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException('TOKEN_REVOKED', 'Verification token has been revoked.', 410);
                }

                if ($document->status === SignDocument::STATUS_REVOKED) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'document_revoked'],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException('TOKEN_REVOKED', 'Document has been revoked.', 410);
                }

                if ($document->status === SignDocument::STATUS_EXPIRED || ($document->expires_at !== null && $document->expires_at->isPast())) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'document_expired'],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException('TOKEN_EXPIRED', 'Document signing deadline has expired.', 410);
                }

                if ($invitation->isExpired()) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'token_expired'],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException('TOKEN_EXPIRED', 'Verification token has expired.', 410);
                }

                if (! in_array($document->status, [SignDocument::STATUS_PENDING, SignDocument::STATUS_IN_PROGRESS], true)) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'invalid_document_status', 'status' => $document->status],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException(
                        'INVALID_STATE_TRANSITION',
                        "Document in status '{$document->status}' cannot be verified for signing.",
                        409
                    );
                }

                if (! in_array($signer->signing_status, [Signer::STATUS_PENDING, Signer::STATUS_READY], true)) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'invitation.verify_failed',
                        'metadata' => ['reason' => 'invalid_signer_status', 'signing_status' => $signer->signing_status],
                        'increment_attempt' => false,
                    ];
                    throw new SignDomainException(
                        'INVALID_STATE_TRANSITION',
                        "Signer in status '{$signer->signing_status}' cannot verify again.",
                        409
                    );
                }

                if ($document->route_type === SignDocument::ROUTE_SEQUENTIAL) {
                    $blockingSigner = Signer::where('document_id', $document->id)
                        ->where('sequence', '<', $signer->sequence)
                        ->where('signing_status', '!=', Signer::STATUS_SIGNED)
                        ->orderBy('sequence')
                        ->first();

                    if ($blockingSigner) {
                        $failureAudit = [
                            'document' => $document,
                            'signer_id' => $signer->id,
                            'invitation_id' => $invitation->id,
                            'event' => 'invitation.verify_failed',
                            'metadata' => [
                                'reason' => 'out_of_turn',
                                'signer_sequence' => $signer->sequence,
                                'waiting_sequence' => $blockingSigner->sequence,
                            ],
                            'increment_attempt' => false,
                        ];
                        throw new SignDomainException(
                            'OUT_OF_TURN',
                            'It is not your turn to sign this document yet.',
                            409,
                            [
                                'can_sign' => false,
                                'signer_sequence' => $signer->sequence,
                                'waiting_sequence' => $blockingSigner->sequence,
                            ]
                        );
                    }
                }

                try {
                    $this->storage->verifyIntegrity($document);
                } catch (SignDomainException $e) {
                    $failureAudit = [
                        'document' => $document,
                        'signer_id' => $signer->id,
                        'invitation_id' => $invitation->id,
                        'event' => 'document.integrity_failed',
                        'metadata' => ['reason' => 'checksum_mismatch_on_verify'],
                        'increment_attempt' => false,
                    ];
                    throw $e;
                }

                $now = now();
                $invitation->update(['verified_at' => $now]);

                $signer->update([
                    'verification_status' => Signer::VERIFY_VERIFIED,
                    'verified_at' => $now,
                    'signing_status' => Signer::STATUS_READY,
                ]);

                SignRoute::where('document_id', $document->id)
                    ->where('signer_id', $signer->id)
                    ->where('status', SignRoute::STATUS_PENDING)
                    ->update([
                        'status' => SignRoute::STATUS_ACTIVE,
                        'activated_at' => $now,
                    ]);

                $this->audit->log(
                    document: $document,
                    event: 'invitation.verified',
                    actorId: $actor->id,
                    signerId: $signer->id,
                    invitationId: $invitation->id,
                    toStatus: Signer::VERIFY_VERIFIED,
                    metadata: [
                        'role' => $signer->role,
                        'sequence' => $signer->sequence,
                        'verified_at' => $now->toIso8601String(),
                    ],
                    request: $request,
                );

                return [
                    'document' => $document,
                    'signer' => $signer->fresh(),
                    'invitation' => $invitation->fresh(),
                ];
            });

            return $result;
        } catch (SignDomainException $e) {
            if ($failureAudit !== null) {
                $this->persistFailureSideEffects($failureAudit, $actor->id, $request);
            }
            throw $e;
        }
    }

    private function resolveInvitationExpiry(SignDocument $document, array $data): Carbon
    {
        if (! empty($data['expires_at'])) {
            $expiry = Carbon::parse((string) $data['expires_at']);
        } else {
            $hours = (int) ($data['expires_in_hours'] ?? config('sign_options.invitation_ttl_hours', 72));
            $expiry = now()->addHours($hours);
        }

        if ($document->expires_at !== null && $expiry->gt($document->expires_at)) {
            return $document->expires_at->copy();
        }

        return $expiry;
    }

    private function persistFailureSideEffects(array $failureAudit, int $actorId, ?Request $request): void
    {
        if ($failureAudit['increment_attempt'] ?? false) {
            $invitation = SignInvitation::find($failureAudit['invitation_id']);
            if ($invitation && ! $invitation->isRevoked()) {
                $attempts = $invitation->failed_attempts + 1;
                $updates = ['failed_attempts' => $attempts];
                if ($attempts >= $invitation->max_attempts) {
                    $updates['revoked_at'] = now();
                    $updates['revoked_reason'] = 'max_attempts_exceeded';
                }
                $invitation->update($updates);
            }
        }

        $this->audit->log(
            document: $failureAudit['document'],
            event: $failureAudit['event'],
            actorId: $actorId,
            signerId: $failureAudit['signer_id'],
            invitationId: $failureAudit['invitation_id'],
            metadata: $failureAudit['metadata'],
            request: $request,
        );
    }

    private function recordIntegrityFailure(int $documentId, int $actorId, ?Request $request): void
    {
        $doc = SignDocument::find($documentId);
        if (! $doc) {
            return;
        }

        $this->audit->log(
            document: $doc,
            event: 'document.integrity_failed',
            actorId: $actorId,
            metadata: ['reason' => 'checksum_mismatch_on_issue'],
            request: $request,
        );
    }
}
