<?php

namespace Modules\Sign\Services;

use Illuminate\Http\Request;
use Modules\Sign\Models\SignAuditLog;
use Modules\Sign\Models\SignDocument;

class SignAuditService
{
    public function log(
        SignDocument $document,
        string $event,
        ?int $actorId = null,
        ?int $signerId = null,
        ?int $invitationId = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        array $metadata = [],
        ?Request $request = null,
    ): SignAuditLog {
        return SignAuditLog::create([
            'document_id' => $document->id,
            'signer_id' => $signerId,
            'invitation_id' => $invitationId,
            'actor_id' => $actorId,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'document_checksum' => $document->checksum,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }
}
