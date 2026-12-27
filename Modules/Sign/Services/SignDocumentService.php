<?php

namespace Modules\Sign\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignAuditLog;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignRoute;
use Throwable;

class SignDocumentService
{
    public function __construct(
        private readonly SignFileStorageService $storage,
        private readonly SignRouteService $routeService,
        private readonly SignAuditService $audit,
    ) {
    }

    public function create(
        User $actor,
        array $data,
        UploadedFile $file,
        ?string $clientIdempotencyKey = null,
        ?Request $request = null,
    ): array {
        if (! Gate::forUser($actor)->allows('create', SignDocument::class)) {
            throw new SignDomainException('FORBIDDEN', 'You do not have permission to create sign documents.', 403);
        }

        $parentId = isset($data['parent_document_id']) ? (int) $data['parent_document_id'] : null;
        $requestedVersion = isset($data['document_version']) ? (int) $data['document_version'] : 1;

        if ($parentId !== null) {
            $parent = SignDocument::find($parentId);
            if (! $parent) {
                throw new SignDomainException('NOT_FOUND', 'Parent document not found.', 404);
            }
            if (! Gate::forUser($actor)->allows('updateRoute', $parent)) {
                throw new SignDomainException('FORBIDDEN', 'You do not have permission to version this document.', 403);
            }
            if ($requestedVersion <= $parent->document_version) {
                $requestedVersion = $parent->document_version + 1;
            }
        }

        $stored = $this->storage->storeUploadedFile($file);

        if (! empty($data['checksum']) && ! hash_equals(strtolower((string) $data['checksum']), strtolower($stored['checksum']))) {
            $this->storage->delete($stored['file_path']);
            throw new SignDomainException(
                'VALIDATION_ERROR',
                'Client-provided checksum does not match server SHA-256 digest.',
                422,
                ['checksum' => ['Checksum mismatch with uploaded file.']]
            );
        }

        $routeType = (string) ($data['route_type'] ?? SignDocument::ROUTE_SEQUENTIAL);
        $verificationMethod = (string) ($data['verification_method'] ?? 'token');
        $expiresAt = ! empty($data['expires_at']) ? Carbon::parse((string) $data['expires_at']) : null;
        $normalizedSigners = $this->routeService->normalizeSigners($data['signers']);

        $requestHash = $this->computeCreationHash([
            'source_module' => (string) $data['source_module'],
            'source_id' => (int) $data['source_id'],
            'document_name' => (string) $data['document_name'],
            'document_version' => $requestedVersion,
            'parent_document_id' => $parentId,
            'route_type' => $routeType,
            'verification_method' => $verificationMethod,
            'expires_at' => $expiresAt?->toIso8601String(),
            'checksum' => $stored['checksum'],
            'signers' => $normalizedSigners,
        ]);

        $idempotencyKey = $clientIdempotencyKey ?: (string) Str::uuid();

        if ($clientIdempotencyKey !== null) {
            $existing = SignDocument::where('created_by', $actor->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                $this->storage->delete($stored['file_path']);
                return $this->resolveIdempotentReplay($existing, $requestHash);
            }
        }

        try {
            $document = DB::transaction(function () use (
                $actor,
                $data,
                $stored,
                $requestedVersion,
                $parentId,
                $routeType,
                $verificationMethod,
                $expiresAt,
                $idempotencyKey,
                $requestHash,
                $normalizedSigners,
                $request,
            ): SignDocument {
                $document = SignDocument::create([
                    'source_module' => (string) $data['source_module'],
                    'source_id' => (int) $data['source_id'],
                    'document_name' => (string) $data['document_name'],
                    'original_filename' => $stored['original_filename'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'file_path' => $stored['file_path'],
                    'checksum' => $stored['checksum'],
                    'document_version' => $requestedVersion,
                    'route_version' => 1,
                    'parent_document_id' => $parentId,
                    'status' => SignDocument::STATUS_DRAFT,
                    'route_type' => $routeType,
                    'verification_method' => $verificationMethod,
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'expires_at' => $expiresAt,
                    'created_by' => $actor->id,
                ]);

                $this->routeService->syncSignersAndRoutes($document, $normalizedSigners, $routeType);

                $this->audit->log(
                    document: $document,
                    event: 'document.created',
                    actorId: $actor->id,
                    toStatus: SignDocument::STATUS_DRAFT,
                    metadata: array_filter([
                        'source_module' => $document->source_module,
                        'source_id' => $document->source_id,
                        'document_version' => $document->document_version,
                        'route_version' => (int) ($document->route_version ?? 1),
                        'parent_document_id' => $document->parent_document_id,
                        'signer_count' => count($normalizedSigners),
                    ], static fn ($v) => $v !== null),
                    request: $request,
                );

                return $document->load(['signers', 'routes']);
            });

            return ['document' => $document, 'replayed' => false];
        } catch (UniqueConstraintViolationException $e) {
            $this->storage->delete($stored['file_path']);
            $winner = SignDocument::where('created_by', $actor->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if (! $winner) {
                throw $e;
            }

            return $this->resolveIdempotentReplay($winner, $requestHash);
        } catch (Throwable $e) {
            $this->storage->delete($stored['file_path']);
            throw $e;
        }
    }

    public function listForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        $query = SignDocument::query()
            ->accessibleBy($user)
            ->with(['signers', 'routes'])
            ->orderByDesc('id');

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['source_module'])) {
            $query->where('source_module', (string) $filters['source_module']);
        }

        return $query->paginate($perPage);
    }

    public function getDetailForUser(User $user, int $documentId): SignDocument
    {
        $document = SignDocument::with(['signers', 'routes'])->find($documentId);

        if (! $document) {
            throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
        }

        if (! Gate::forUser($user)->allows('view', $document)) {
            throw new SignDomainException('FORBIDDEN', 'You do not have permission to view this document.', 403);
        }

        return $document;
    }

    public function updateRoute(User $actor, int $documentId, array $data, ?Request $request = null): SignDocument
    {
        return DB::transaction(function () use ($actor, $documentId, $data, $request): SignDocument {
            $document = SignDocument::lockForUpdate()->find($documentId);

            if (! $document) {
                throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
            }

            if (! Gate::forUser($actor)->allows('updateRoute', $document)) {
                throw new SignDomainException('FORBIDDEN', 'You do not have permission to configure this document route.', 403);
            }

            if (! $document->isDraft()) {
                throw new SignDomainException(
                    'DOCUMENT_LOCKED',
                    'Signing route cannot be modified after the document is published.',
                    409
                );
            }

            $routeType = (string) $data['route_type'];
            $nextRouteVersion = ((int) ($document->route_version ?? 1)) + 1;
            $updates = [
                'route_type' => $routeType,
                'route_version' => $nextRouteVersion,
            ];

            if (! empty($data['verification_method'])) {
                $updates['verification_method'] = (string) $data['verification_method'];
            }

            if (array_key_exists('expires_at', $data)) {
                $updates['expires_at'] = $data['expires_at'] !== null
                    ? Carbon::parse((string) $data['expires_at'])
                    : null;
            }

            $document->fill($updates)->save();

            $normalizedSigners = $this->routeService->normalizeSigners($data['signers']);
            $this->routeService->syncSignersAndRoutes($document, $normalizedSigners, $routeType);

            $this->audit->log(
                document: $document,
                event: 'route.updated',
                actorId: $actor->id,
                fromStatus: $document->status,
                toStatus: $document->status,
                metadata: [
                    'route_type' => $routeType,
                    'route_version' => $nextRouteVersion,
                    'signer_count' => count($normalizedSigners),
                ],
                request: $request,
            );

            return $document->load(['signers', 'routes']);
        });
    }

    /**
     * Shared guard for downstream AI-01 / AI-02 and MF-03/04 services to verify source snapshot & ACL freshness (SYS-02).
     */
    public function assertSnapshotValid(
        User $actor,
        int $documentId,
        int $expectedDocumentVersion,
        string $expectedChecksum,
        ?int $expectedRouteVersion = null,
    ): SignDocument {
        $document = SignDocument::find($documentId);

        if (! $document) {
            throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
        }

        if (! Gate::forUser($actor)->allows('requestAiAnalysis', $document)) {
            throw new SignDomainException('FORBIDDEN', 'You do not have permission to access AI analysis for this document.', 403);
        }

        if (in_array($document->status, [SignDocument::STATUS_REVOKED, SignDocument::STATUS_EXPIRED], true)
            || ($document->expires_at !== null && $document->expires_at->isPast())) {
            throw new SignDomainException(
                'STALE_PREDICTION',
                'Document is revoked or expired; snapshot is no longer valid.',
                409
            );
        }

        if ((int) $document->document_version !== $expectedDocumentVersion
            || ! hash_equals(strtolower($document->checksum), strtolower($expectedChecksum))
            || ($expectedRouteVersion !== null && (int) ($document->route_version ?? 1) !== $expectedRouteVersion)) {
            throw new SignDomainException(
                'STALE_PREDICTION',
                'Source document version, checksum, or ACL route has changed since snapshot creation.',
                409
            );
        }

        $this->storage->verifyIntegrity($document);

        return $document;
    }

    public function publish(
        User $actor,
        int $documentId,
        ?string $clientIdempotencyKey = null,
        ?Request $request = null,
    ): array {
        try {
            return DB::transaction(function () use ($actor, $documentId, $clientIdempotencyKey, $request): array {
                $document = SignDocument::lockForUpdate()->find($documentId);

                if (! $document) {
                    throw new SignDomainException('NOT_FOUND', 'Sign document not found.', 404);
                }

                if (! Gate::forUser($actor)->allows('publish', $document)) {
                    throw new SignDomainException('FORBIDDEN', 'You do not have permission to publish this document.', 403);
                }

                if (! $document->isDraft()) {
                    if ($clientIdempotencyKey !== null) {
                        $publishAudit = SignAuditLog::where('document_id', $document->id)
                            ->where('event', 'document.published')
                            ->latest('id')
                            ->first();
                        if (($publishAudit?->metadata['idempotency_key'] ?? null) === $clientIdempotencyKey) {
                            return [
                                'document' => $document->load(['signers', 'routes']),
                                'replayed' => true,
                            ];
                        }
                    }

                    throw new SignDomainException(
                        'INVALID_STATE_TRANSITION',
                        "Document in status '{$document->status}' cannot be published.",
                        409
                    );
                }

                if ($document->signers()->count() < 1) {
                    throw new SignDomainException(
                        'VALIDATION_ERROR',
                        'At least one signer is required before publishing.',
                        422
                    );
                }

                if ($document->expires_at !== null && $document->expires_at->isPast()) {
                    throw new SignDomainException(
                        'INVALID_STATE_TRANSITION',
                        'Cannot publish a document whose deadline has already expired.',
                        409
                    );
                }

                $this->storage->verifyIntegrity($document);

                $now = now();
                $document->update([
                    'status' => SignDocument::STATUS_PENDING,
                    'published_at' => $now,
                    'locked_at' => $now,
                ]);

                if ($document->route_type === SignDocument::ROUTE_PARALLEL) {
                    Signer::where('document_id', $document->id)->update(['signing_status' => Signer::STATUS_READY]);
                    SignRoute::where('document_id', $document->id)->update([
                        'status' => SignRoute::STATUS_ACTIVE,
                        'activated_at' => $now,
                    ]);
                } else {
                    $firstSequence = (int) $document->signers()->min('sequence');
                    Signer::where('document_id', $document->id)
                        ->where('sequence', $firstSequence)
                        ->update(['signing_status' => Signer::STATUS_READY]);
                    SignRoute::where('document_id', $document->id)
                        ->where('sequence', $firstSequence)
                        ->update([
                            'status' => SignRoute::STATUS_ACTIVE,
                            'activated_at' => $now,
                        ]);
                }

                $this->audit->log(
                    document: $document,
                    event: 'document.published',
                    actorId: $actor->id,
                    fromStatus: SignDocument::STATUS_DRAFT,
                    toStatus: SignDocument::STATUS_PENDING,
                    metadata: array_filter([
                        'route_type' => $document->route_type,
                        'published_at' => $now->toIso8601String(),
                        'idempotency_key' => $clientIdempotencyKey,
                    ], static fn ($v) => $v !== null),
                    request: $request,
                );

                return [
                    'document' => $document->fresh()->load(['signers', 'routes']),
                    'replayed' => false,
                ];
            });
        } catch (SignDomainException $e) {
            if ($e->errorCode() === 'FILE_INTEGRITY_MISMATCH') {
                $doc = SignDocument::find($documentId);
                if ($doc) {
                    $this->audit->log(
                        document: $doc,
                        event: 'document.integrity_failed',
                        actorId: $actor->id,
                        metadata: ['reason' => 'checksum_mismatch_on_publish'],
                        request: $request,
                    );
                }
            }
            throw $e;
        }
    }

    private function resolveIdempotentReplay(SignDocument $existing, string $requestHash): array
    {
        if (! hash_equals($existing->request_hash, $requestHash)) {
            throw new SignDomainException(
                'IDEMPOTENCY_CONFLICT',
                'Idempotency key has already been used for a different document payload.',
                409
            );
        }

        return [
            'document' => $existing->load(['signers', 'routes']),
            'replayed' => true,
        ];
    }

    private function computeCreationHash(array $payload): string
    {
        $canonical = function (mixed $value) use (&$canonical): mixed {
            if (! is_array($value)) {
                return $value;
            }
            if (! array_is_list($value)) {
                ksort($value);
            }
            return array_map($canonical, $value);
        };

        return hash('sha256', json_encode($canonical($payload), JSON_THROW_ON_ERROR));
    }
}
