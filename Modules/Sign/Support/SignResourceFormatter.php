<?php

namespace Modules\Sign\Support;

use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignInvitation;
use Modules\Sign\Models\SignRoute;

final class SignResourceFormatter
{
    public static function documentSummary(SignDocument $document): array
    {
        return [
            'document_id' => $document->id,
            'source_module' => $document->source_module,
            'source_id' => $document->source_id,
            'document_name' => $document->document_name,
            'document_version' => $document->document_version,
            'checksum' => $document->checksum,
            'status' => $document->status,
            'route_type' => $document->route_type,
            'verification_method' => $document->verification_method,
            'expires_at' => $document->expires_at?->toIso8601String(),
            'created_by' => $document->created_by,
            'created_at' => $document->created_at?->toIso8601String(),
        ];
    }

    public static function documentDetail(SignDocument $document): array
    {
        $document->loadMissing(['signers', 'routes']);

        return [
            'document_id' => $document->id,
            'source_module' => $document->source_module,
            'source_id' => $document->source_id,
            'document_name' => $document->document_name,
            'original_filename' => $document->original_filename,
            'mime_type' => $document->mime_type,
            'file_size' => $document->file_size,
            'checksum' => $document->checksum,
            'document_version' => $document->document_version,
            'route_version' => (int) ($document->route_version ?? 1),
            'snapshot_fingerprint' => $document->snapshotFingerprint(),
            'parent_document_id' => $document->parent_document_id,
            'status' => $document->status,
            'route_type' => $document->route_type,
            'verification_method' => $document->verification_method,
            'published_at' => $document->published_at?->toIso8601String(),
            'expires_at' => $document->expires_at?->toIso8601String(),
            'locked_at' => $document->locked_at?->toIso8601String(),
            'created_by' => $document->created_by,
            'created_at' => $document->created_at?->toIso8601String(),
            'updated_at' => $document->updated_at?->toIso8601String(),
            'signers' => $document->signers->map(fn (Signer $signer): array => self::signer($signer))->values()->all(),
            'routes' => $document->routes->map(fn (SignRoute $route): array => self::route($route))->values()->all(),
        ];
    }

    public static function signer(Signer $signer): array
    {
        return [
            'signer_id' => $signer->id,
            'user_id' => $signer->user_id,
            'role' => $signer->role,
            'sequence' => $signer->sequence,
            'signing_status' => $signer->signing_status,
            'verification_method' => $signer->verification_method,
            'verification_status' => $signer->verification_status,
            'signature_positions' => $signer->signature_positions,
            'verified_at' => $signer->verified_at?->toIso8601String(),
            'signed_at' => $signer->signed_at?->toIso8601String(),
        ];
    }

    public static function route(SignRoute $route): array
    {
        return [
            'route_id' => $route->id,
            'route_type' => $route->route_type,
            'sequence' => $route->sequence,
            'signer_id' => $route->signer_id,
            'status' => $route->status,
            'activated_at' => $route->activated_at?->toIso8601String(),
            'completed_at' => $route->completed_at?->toIso8601String(),
        ];
    }

    public static function invitation(SignInvitation $invitation, Signer $signer, ?string $plainToken, bool $replayed = false): array
    {
        return [
            'invitation_id' => $invitation->id,
            'signer_id' => $signer->id,
            'user_id' => $signer->user_id,
            'verification_method' => $invitation->verification_method,
            'expires_at' => $invitation->expires_at?->toIso8601String(),
            'token' => $plainToken,
            'replayed' => $replayed,
        ];
    }

    public static function verification(SignDocument $document, Signer $signer, SignInvitation $invitation): array
    {
        return [
            'document_id' => $document->id,
            'signer_id' => $signer->id,
            'user_id' => $signer->user_id,
            'role' => $signer->role,
            'sequence' => $signer->sequence,
            'verification_status' => $signer->verification_status,
            'can_sign' => true,
            'verified_at' => $invitation->verified_at?->toIso8601String(),
        ];
    }
}
