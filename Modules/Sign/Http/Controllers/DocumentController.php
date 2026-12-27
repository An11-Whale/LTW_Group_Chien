<?php

namespace Modules\Sign\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Sign\Http\Requests\IndexDocumentRequest;
use Modules\Sign\Http\Requests\PublishDocumentRequest;
use Modules\Sign\Http\Requests\StoreDocumentRequest;
use Modules\Sign\Http\Requests\UpdateRouteRequest;
use Modules\Sign\Services\SignDocumentService;
use Modules\Sign\Support\ApiResponse;
use Modules\Sign\Support\SignResourceFormatter;

class DocumentController
{
    public function __construct(
        private readonly SignDocumentService $documentService,
    ) {
    }

    public function index(IndexDocumentRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $paginator = $this->documentService->listForUser(
            $request->user(),
            $filters,
            (int) ($filters['per_page'] ?? 15)
        );

        return ApiResponse::success([
            'items' => collect($paginator->items())
                ->map(fn ($doc): array => SignResourceFormatter::documentSummary($doc))
                ->values()
                ->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], 'Documents retrieved');
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $idempotencyKey = $validated['idempotency_key'] ?? null;

        $result = $this->documentService->create(
            actor: $request->user(),
            data: $validated,
            file: $request->file('file'),
            clientIdempotencyKey: $idempotencyKey ?: null,
            request: $request,
        );

        $status = $result['replayed'] ? 200 : 201;
        $message = $result['replayed'] ? 'Document already created' : 'Document created';

        return ApiResponse::success(
            SignResourceFormatter::documentDetail($result['document']),
            $message,
            $status
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $document = $this->documentService->getDetailForUser($request->user(), $id);

        return ApiResponse::success(
            SignResourceFormatter::documentDetail($document),
            'Document retrieved'
        );
    }

    public function updateRoute(UpdateRouteRequest $request, int $id): JsonResponse
    {
        $document = $this->documentService->updateRoute(
            actor: $request->user(),
            documentId: $id,
            data: $request->validated(),
            request: $request,
        );

        return ApiResponse::success(
            SignResourceFormatter::documentDetail($document),
            'Signing route updated'
        );
    }

    public function publish(PublishDocumentRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->documentService->publish(
            actor: $request->user(),
            documentId: $id,
            clientIdempotencyKey: $validated['idempotency_key'] ?? null,
            request: $request,
        );

        $message = $result['replayed'] ? 'Document already published' : 'Document published';

        return ApiResponse::success(
            SignResourceFormatter::documentDetail($result['document']),
            $message
        );
    }
}
