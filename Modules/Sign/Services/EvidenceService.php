<?php

namespace Modules\Sign\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Sign\Models\SignEvidence;

class EvidenceService
{
    public const DISK = 'local'; // đĩa riêng tư, không public

    /**
     * File kết quả = bản sao đúng từng byte của file đã gửi ký.
     * KHÔNG đóng dấu chữ ký lên PDF và KHÔNG phải chữ ký số có chứng thư.
     */
    public function buildResult(object $document): array
    {
        $disk = Storage::disk(self::DISK);

        if ($disk->exists($document->file_path)) {
            $bytes = $disk->get($document->file_path);
        } else {
            $privatePath = storage_path('app/private/'.ltrim((string) $document->file_path, '/'));
            abort_unless(is_file($privatePath), 409, 'Không tìm thấy file gốc.');
            $bytes = file_get_contents($privatePath);
            abort_unless($bytes !== false, 409, 'Không đọc được file gốc.');
        }

        $hash = hash('sha256', $bytes);
        abort_unless(hash_equals(strtolower((string) $document->checksum), strtolower($hash)), 409, 'File gốc đã bị thay đổi (sai checksum).');

        $ext = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'bin';
        $path = "sign/results/{$document->id}/{$hash}.{$ext}";
        abort_unless($disk->put($path, $bytes), 500, 'Không ghi được file kết quả.');

        return ['path' => $path, 'sha256' => $hash];
    }

    /** Gọi bên trong transaction đang khóa hồ sơ. */
    public function record(object $document, string $status, ?string $reason, ?array $result = null): SignEvidence
    {
        if ($existing = SignEvidence::where('document_id', $document->id)->first()) {
            return $existing;
        }

        $rows = fn (string $table, array $columns) => DB::table($table)
            ->where('document_id', $document->id)->orderBy('id')->get($columns)->all();

        $payload = json_encode([
            'document_id' => (int) $document->id,
            'document_version' => (int) ($document->document_version ?? $document->version ?? 1),
            'original_sha256' => $document->checksum,
            'result_sha256' => $result['sha256'] ?? null,
            'final_status' => $status,
            'reason' => $reason,
            'route' => $rows('sign_routes', ['signer_id', 'sequence', 'status']),
            'decisions' => $rows('sign_decisions', ['id', 'signer_id', 'decision', 'reason', 'checksum', 'decided_at']),
            'history' => $rows('sign_status_histories', ['from_status', 'to_status', 'actor_id', 'reason', 'created_at']),
            'certified_digital_signature' => false,
            'recorded_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return SignEvidence::create([
            'document_id' => $document->id,
            'final_status' => $status,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $payload),
            'result_path' => $result['path'] ?? null,
            'result_sha256' => $result['sha256'] ?? null,
            'documents_sync' => 'pending', // module Documents
            'created_at' => now(),
        ]);
    }
}
