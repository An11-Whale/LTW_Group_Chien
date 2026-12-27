<?php

namespace Modules\Sign\Services;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Sign\Jobs\CompleteSignDocument;

/**
 * Điều phối quy trình ký (SIG-MF-04, SIG-MF-05).
 * Tuyến ký: route_type = 'parallel' hoặc cùng sequence = ký song song; khác sequence ở 'sequential' = ký tuần tự.
 * Mọi thay đổi đều khóa dòng sign_documents nên callback lặp hoặc đồng thời không tạo hiệu ứng trùng.
 */
class WorkflowService
{
    public const OPEN = ['pending', 'in_progress'];

    public function __construct(private EvidenceService $evidence) {}

    /** TV2 gọi hàm này SAU KHI đã commit quyết định ký/từ chối. */
    public function advance(int $id, ?int $actorId = null): array
    {
        $state = $this->locked($id, function (object $doc) use ($actorId) {
            if (! in_array($doc->status, self::OPEN, true)) {
                return; // hồ sơ đã kết thúc: quyết định đến muộn không có tác dụng
            }

            [$routes, $decisions] = $this->load($doc);

            if ($rejected = $decisions->firstWhere('decision', 'rejected')) {
                $this->close($doc, 'rejected', $rejected->reason, $actorId);

                return;
            }

            $signed = $decisions->where('decision', 'signed')->pluck('signer_id')->flip();
            $allSigned = $routes->every(fn ($r) => $signed->has($r->signer_id));

            if (! $allSigned && $this->isPastExpiry($doc)) {
                $this->close($doc, 'expired', 'Quá hạn ký.', null);

                return;
            }

            $isParallel = ($doc->route_type ?? 'sequential') === 'parallel';
            if (! $isParallel) {
                $this->assertSigningOrder($routes, $decisions);
            }

            $groups = $isParallel ? collect([1 => $routes]) : $routes->groupBy('sequence');
            $current = null;
            $hasSigningStatus = Schema::hasColumn('sign_signers', 'signing_status');

            foreach ($groups as $order => $step) {
                $done = $step->every(fn ($r) => $signed->has($r->signer_id));
                if (! $done && $current === null) {
                    $current = $order;
                }
                foreach ($step as $r) {
                    $isSigned = $signed->has($r->signer_id);
                    $status = $isSigned ? 'signed' : ($order == $current ? 'ready' : 'waiting');
                    DB::table('sign_routes')->where('id', $r->id)->update(['status' => $status]);

                    if ($hasSigningStatus && ! $isSigned && $order == $current) {
                        DB::table('sign_signers')
                            ->where('id', $r->signer_id)
                            ->where('signing_status', 'pending')
                            ->update(['signing_status' => 'ready']);
                    }
                }
            }

            if ($signed->isNotEmpty() && $doc->status === 'pending') {
                $this->transition($doc, 'in_progress', 'first-signature', $actorId);
            }

            if ($allSigned) {
                CompleteSignDocument::dispatch($doc->id)->afterCommit();
            }
        });

        return $state;
    }

    public function complete(int $id, ?int $actorId = null): array
    {
        return $this->locked($id, function (object $doc) use ($actorId) {
            if ($doc->status === 'completed') {
                return;
            }
            abort_unless(in_array($doc->status, self::OPEN, true), 409, "Hồ sơ đang ở trạng thái {$doc->status}.");

            [$routes, $decisions] = $this->load($doc);
            abort_if($decisions->contains('decision', 'rejected'), 409, 'Có người từ chối ký.');
            $signed = $decisions->where('decision', 'signed')->pluck('signer_id')->flip();
            abort_unless($routes->every(fn ($r) => $signed->has($r->signer_id)), 409, 'Chưa đủ lượt ký bắt buộc.');

            if (($doc->route_type ?? 'sequential') !== 'parallel') {
                $this->assertSigningOrder($routes, $decisions);
            }

            $result = $this->evidence->buildResult($doc);
            DB::table('sign_routes')->where('document_id', $doc->id)->update(['status' => 'signed']);
            $this->transition($doc, 'completed', 'final', $actorId);
            $this->evidence->record($doc, 'completed', null, $result);
        });
    }

    public function expire(int $id, ?int $actorId = null): array
    {
        return $this->locked($id, function (object $doc) use ($actorId) {
            if ($doc->status === 'expired') {
                return;
            }
            abort_unless(in_array($doc->status, self::OPEN, true), 409, "Hồ sơ đang ở trạng thái {$doc->status}.");
            abort_unless($this->isPastExpiry($doc), 409, 'Hồ sơ chưa đến hạn.');

            [$routes, $decisions] = $this->load($doc);
            $signed = $decisions->where('decision', 'signed')->pluck('signer_id')->flip();
            abort_if($routes->every(fn ($r) => $signed->has($r->signer_id)), 409, 'Đã đủ chữ ký trong hạn, hãy hoàn tất hồ sơ.');

            $this->close($doc, 'expired', 'Quá hạn ký.', $actorId);
        });
    }

    public function revoke(int $id, int $actorId, string $reason): array
    {
        return $this->locked($id, function (object $doc) use ($actorId, $reason) {
            if ($doc->status === 'revoked') {
                return;
            }
            abort_unless(in_array($doc->status, ['draft', ...self::OPEN], true), 409, "Không thể thu hồi hồ sơ {$doc->status}.");
            $this->close($doc, 'revoked', $reason, $actorId);
        });
    }

    /** Ghi lỗi xử lý nền vào lịch sử. Không đổi trạng thái hồ sơ để vẫn thử lại hoặc thu hồi được. */
    public function recordFailure(int $id, string $jobId, string $message): void
    {
        DB::transaction(function () use ($id, $jobId, $message) {
            $doc = DB::table('sign_documents')->where('id', $id)->lockForUpdate()->first();
            if (! $doc || ! in_array($doc->status, self::OPEN, true)) {
                return;
            }
            DB::table('sign_status_histories')->insertOrIgnore([
                'document_id' => $id, 'event_key' => "job-failed:{$jobId}", 'from_status' => $doc->status,
                'to_status' => $doc->status, 'actor_id' => null, 'reason' => $message, 'created_at' => now(),
            ]);
        }, 3);
    }

    public function state(int $id): array
    {
        $doc = DB::table('sign_documents')->find($id);
        abort_if(! $doc, 404);
        $routes = DB::table('sign_routes')->where('document_id', $id)
            ->orderBy('sequence')->orderBy('id')->get(['signer_id', 'sequence', 'status']);

        return [
            'document_id' => (int) $doc->id,
            'status' => $doc->status,
            'expires_at' => $doc->expires_at,
            // Chỉ còn ý nghĩa khi hồ sơ chưa kết thúc.
            'last_error' => in_array($doc->status, self::OPEN, true)
                ? DB::table('sign_status_histories')->where('document_id', $id)
                    ->where('event_key', 'like', 'job-failed:%')->orderByDesc('id')->value('reason')
                : null,
            'progress' => ['signed' => $routes->where('status', 'signed')->count(), 'total' => $routes->count()],
            'route' => $routes->all(),
            'history' => DB::table('sign_status_histories')->where('document_id', $id)->orderBy('id')
                ->get(['from_status', 'to_status', 'actor_id', 'reason', 'created_at'])->all(),
        ];
    }

    private function locked(int $id, Closure $work): array
    {
        DB::transaction(function () use ($id, $work) {
            $doc = DB::table('sign_documents')->where('id', $id)->lockForUpdate()->first();
            abort_if(! $doc, 404);
            $work($doc);
        }, 3);

        return $this->state($id);
    }

    /** Chỉ tính quyết định đúng checksum và được ghi trong hạn. */
    private function load(object $doc): array
    {
        $routes = DB::table('sign_routes')->where('document_id', $doc->id)->orderBy('sequence')->orderBy('id')->get();
        abort_if($routes->isEmpty(), 409, 'Hồ sơ chưa có tuyến ký.');

        /** @var Collection $decisions */
        $decisions = DB::table('sign_decisions')->where('document_id', $doc->id)->orderBy('id')->get()
            ->filter(fn ($d) => ($d->checksum ?? $d->checksum_verified ?? null) === $doc->checksum
                && $routes->contains('signer_id', $d->signer_id)
                && (! $doc->expires_at || Carbon::parse($d->decided_at)->lte(Carbon::parse($doc->expires_at))));

        return [$routes, $decisions];
    }

    /** Lượt sau chỉ hợp lệ khi được ghi sau khi MỌI người ở các lượt trước đã ký (theo id quyết định). */
    private function assertSigningOrder(Collection $routes, Collection $decisions): void
    {
        $signedAt = $decisions->where('decision', 'signed')->groupBy('signer_id')->map(fn ($d) => $d->min('id'));
        $previousDone = 0; // PHP_INT_MAX khi còn lượt trước chưa ký

        foreach ($routes->groupBy('sequence') as $step) {
            $ids = $step->map(fn ($r) => $signedAt->get($r->signer_id));
            abort_if($ids->filter()->contains(fn ($id) => $id < $previousDone), 409, 'Có chữ ký sai lượt, cần kiểm tra lại.');
            $previousDone = $ids->contains(null) ? PHP_INT_MAX : max($previousDone, $ids->max());
        }
    }

    private function isPastExpiry(object $doc): bool
    {
        return $doc->expires_at && now()->gt(Carbon::parse($doc->expires_at));
    }

    private function close(object $doc, string $status, ?string $reason, ?int $actorId): void
    {
        [$routes, $decisions] = DB::table('sign_routes')->where('document_id', $doc->id)->exists()
            ? $this->load($doc) : [collect(), collect()];

        // Giữ nguyên các quyết định đã xảy ra, chỉ chặn những lượt chưa hoàn thành.
        foreach ($routes as $r) {
            $decision = $decisions->firstWhere('signer_id', $r->signer_id)?->decision;
            DB::table('sign_routes')->where('id', $r->id)->update(['status' => $decision ?? 'cancelled']);
        }

        if (Schema::hasColumn('sign_signers', 'signing_status')) {
            DB::table('sign_signers')
                ->where('document_id', $doc->id)
                ->whereIn('signing_status', ['pending', 'ready'])
                ->update(['signing_status' => 'cancelled']);
        }

        // SIG-AC-05 & SIG-POL-07: Thu hồi toàn bộ lời mời chưa dùng khi hồ sơ đóng (rejected/expired/revoked).
        if (Schema::hasTable('sign_invitations')) {
            DB::table('sign_invitations')
                ->where('document_id', $doc->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'document_'.$status,
                ]);
        }

        $previousStatus = $doc->status;
        $this->transition($doc, $status, 'final', $actorId, $reason);

        if (Schema::hasTable('sign_audit_logs')) {
            DB::table('sign_audit_logs')->insert([
                'document_id' => $doc->id,
                'actor_id' => $actorId,
                'event' => 'document.'.$status,
                'from_status' => $previousStatus,
                'to_status' => $status,
                'document_checksum' => $doc->checksum,
                'metadata' => $reason !== null ? json_encode(['reason' => $reason], JSON_UNESCAPED_UNICODE) : null,
                'created_at' => now(),
            ]);
        }

        $this->evidence->record($doc, $status, $reason);
    }

    private function transition(object $doc, string $to, string $key, ?int $actorId, ?string $reason = null): void
    {
        DB::table('sign_status_histories')->insert([
            'document_id' => $doc->id, 'event_key' => $key, 'from_status' => $doc->status,
            'to_status' => $to, 'actor_id' => $actorId, 'reason' => $reason, 'created_at' => now(),
        ]);
        DB::table('sign_documents')->where('id', $doc->id)->update(['status' => $to]);
        $doc->status = $to;
    }
}
