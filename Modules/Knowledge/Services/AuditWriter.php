<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AuditWriter
{
    // Gọi bên trong DB::transaction của nơi tạo hồ sơ. Không ghi nội dung bài.
    public function record(User $actor, string $scope, string $event, int $subjectId, string $requestKey, ?string $reason = null): void
    {
        [$type, $status] = match ($event) {
            'attachment.uploaded', 'attachment.revised' => ['attachment', 'active'],
            'attachment.revoked' => ['attachment', 'revoked'],
            'topic.created' => ['topic', 'active'],
            'article.draft_revised', 'article.draft_created' => ['article', 'draft'],
            default => throw new InvalidArgumentException("Sự kiện không hợp lệ: $event"),
        };

        DB::table('knowledge_audits')->insert([
            'scope_key' => $scope,
            'created_at' => now('UTC'),
            'actor_id' => $actor->id,
            'event' => $event,
            'subject_type' => $type,
            'subject_id' => $subjectId,
            'request_key' => $requestKey,
            'from_status' => match ($event) {
                'article.draft_revised' => 'draft',
                'attachment.revised', 'attachment.revoked' => 'active',
                default => null,
            },
            'reason' => $reason,
            'to_status' => $status,
        ]);
    }
}
