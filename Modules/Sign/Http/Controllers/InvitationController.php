<?php

namespace Modules\Sign\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Sign\Http\Requests\StoreInvitationsRequest;
use Modules\Sign\Http\Requests\VerifyInvitationRequest;
use Modules\Sign\Services\SignInvitationService;
use Modules\Sign\Support\ApiResponse;
use Modules\Sign\Support\SignResourceFormatter;

class InvitationController
{
    public function __construct(
        private readonly SignInvitationService $invitationService,
    ) {
    }

    public function store(StoreInvitationsRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->invitationService->issue(
            actor: $request->user(),
            documentId: $id,
            data: $validated,
            clientIdempotencyKey: $validated['idempotency_key'] ?? null,
            request: $request,
        );

        $items = array_map(
            static fn (array $entry): array => SignResourceFormatter::invitation(
                $entry['invitation'],
                $entry['signer'],
                $entry['plain_token'],
                $entry['replayed'],
            ),
            $result['items']
        );

        $status = $result['replayed'] ? 200 : 201;
        $message = $result['replayed'] ? 'Invitations already issued' : 'Invitations issued';

        return ApiResponse::success([
            'document_id' => $result['document']->id,
            'invitations' => $items,
        ], $message, $status);
    }

    public function verify(VerifyInvitationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->invitationService->verify(
            actor: $request->user(),
            plainToken: (string) $validated['token'],
            expectedDocumentId: isset($validated['document_id']) ? (int) $validated['document_id'] : null,
            request: $request,
        );

        return ApiResponse::success(
            SignResourceFormatter::verification($result['document'], $result['signer'], $result['invitation']),
            'Verification successful'
        );
    }
}
