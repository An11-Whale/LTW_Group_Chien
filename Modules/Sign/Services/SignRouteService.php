<?php

namespace Modules\Sign\Services;

use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignRoute;

class SignRouteService
{
    public function syncSignersAndRoutes(SignDocument $document, array $signersInput, string $routeType): void
    {
        if (! $document->isDraft()) {
            throw new SignDomainException(
                'DOCUMENT_LOCKED',
                'Cannot modify signers or route after document is published.',
                409
            );
        }

        // Delete routes before signers to honor restrictOnDelete foreign keys across all DBMS drivers.
        SignRoute::where('document_id', $document->id)->delete();
        Signer::where('document_id', $document->id)->delete();

        $sorted = $this->normalizeSigners($signersInput);

        foreach ($sorted as $item) {
            $signer = Signer::create([
                'document_id' => $document->id,
                'user_id' => $item['user_id'],
                'role' => $item['role'],
                'sequence' => $item['sequence'],
                'signing_status' => Signer::STATUS_PENDING,
                'verification_method' => $item['verification_method'],
                'verification_status' => Signer::VERIFY_UNVERIFIED,
                'signature_positions' => $item['signature_positions'],
            ]);

            SignRoute::create([
                'document_id' => $document->id,
                'route_type' => $routeType,
                'sequence' => $item['sequence'],
                'signer_id' => $signer->id,
                'status' => SignRoute::STATUS_PENDING,
            ]);
        }
    }

    public function normalizeSigners(array $signersInput): array
    {
        $normalized = array_map(static function (array $signer): array {
            return [
                'user_id' => (int) $signer['user_id'],
                'role' => (string) $signer['role'],
                'sequence' => (int) $signer['sequence'],
                'verification_method' => $signer['verification_method'] ?? null,
                'signature_positions' => $signer['signature_positions'] ?? null,
            ];
        }, $signersInput);

        usort($normalized, static fn (array $a, array $b): int => [$a['sequence'], $a['user_id']] <=> [$b['sequence'], $b['user_id']]);

        return $normalized;
    }
}
