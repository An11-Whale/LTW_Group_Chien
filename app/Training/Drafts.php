<?php

namespace App\Training;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Application service: một cổng ghi dữ liệu, dùng được từ HTTP và kiểm thử.
 * Không nhét transaction vào Blade hoặc gọi thẳng Model::create($request->all()).
 */
final class Drafts
{
    public function __construct(private Registry $registry) {}

    public function owned(User $user, string $module, string $id, bool $lock = false): Record
    {
        abort_unless($this->registry->mayRun($module, $user), 403);
        // UUID invalid phải là 404, không để PostgreSQL/SQL Server ném lỗi cast ở query.
        abort_unless(Str::isUuid($id), 404);
        // Module permission KHÔNG thay thế row-level ACL. Kể cả admin cũng chỉ xem
        // bản nháp của mình ở vùng thực hành; đổi ID hay module không được lộ dữ liệu.
        $query = Record::where('module', $module)->where('owner_id', $user->id);
        if ($lock) $query->lockForUpdate();
        return $query->findOrFail($id);
    }

    public function create(User $user, string $module, string $title, array $payload, string $key): Record
    {
        abort_unless($this->registry->mayRun($module, $user), 403);
        $payload = $this->registry->workflow($module)->validate($payload);
        $hash = $this->hash($title, $payload);
        $find = fn () => Record::where('owner_id', $user->id)->where('module', $module)
            ->where('idempotency_key', $key)->first();
        if ($existing = $find()) return $this->replay($existing, $hash);
        try {
            return DB::transaction(function () use ($user, $module, $title, $payload, $key, $hash) {
                $record = new Record;
                $record->id = (string)Str::uuid();
                $record->fill(['owner_id' => $user->id, 'module' => $module, 'title' => $title,
                    'payload' => $payload, 'payload_hash' => $hash, 'creation_hash' => $hash,
                    'idempotency_key' => $key, 'revision' => 1])->save();
                $this->snapshot($record);
                $this->audit($record, $user->id, 'draft.created');
                return $record;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Unique index mới là hàng rào đồng thời thật; check-before-insert không đủ.
            // Bắt SAU rollback để PostgreSQL không còn ở transaction aborted.
            $winner = $find();
            if (!$winner) throw $e;
            return $this->replay($winner, $hash);
        }
    }

    public function update(User $user, string $module, string $id, int $expectedRevision, string $title, array $payload): Record
    {
        // Service cũng phải kiểm tra quyền, không dựa vào việc caller là Controller.
        $this->owned($user, $module, $id);
        $payload = $this->registry->workflow($module)->validate($payload);
        return DB::transaction(function () use ($user, $module, $id, $expectedRevision, $title, $payload) {
            $record = $this->owned($user, $module, $id, true);
            abort_unless($record->revision === $expectedRevision, 409, 'Bản nháp đã thay đổi. Hãy tải lại trước khi sửa.');
            $hash = $this->hash($title, $payload);
            // Lưu cùng nội dung lần nữa không tăng revision hoặc tạo audit giả.
            if (hash_equals($record->payload_hash, $hash)) return $record;
            $record->fill(['title' => $title, 'payload' => $payload, 'payload_hash' => $hash,
                'revision' => $record->revision + 1])->save();
            $this->snapshot($record); // Cùng transaction; không tăng revision rồi bỏ mất dữ liệu cũ.
            Run::where('record_id', $record->id)->whereIn('status', ['queued', 'running'])
                ->update(['status' => 'expired', 'error_code' => 'source_changed']);
            $this->audit($record, $user->id, 'draft.revised');
            return $record;
        });
    }

    public function enqueue(User $user, string $module, string $id, int $expectedRevision, string $key): Run
    {
        return DB::transaction(function () use ($user, $module, $id, $expectedRevision, $key) {
            // Khóa record làm cho enqueue và sửa revision có thứ tự rõ ràng.
            $record = $this->owned($user, $module, $id, true);
            if ($existing = Run::where('record_id', $id)->where('idempotency_key', $key)->first()) {
                abort_unless($existing->revision === $expectedRevision, 409, 'Không tái dùng key cho revision khác.');
                return $existing;
            }
            abort_unless($record->revision === $expectedRevision, 409, 'Hãy kiểm tra lại revision hiện tại.');
            $run = new Run;
            $run->id = (string)Str::uuid();
            $run->fill(['record_id' => $id, 'requested_by' => $user->id, 'revision' => $record->revision,
                'payload_hash' => $record->payload_hash, 'idempotency_key' => $key, 'status' => 'queued'])->save();
            $this->audit($record, $user->id, 'check.queued');
            DB::afterCommit(function () use ($run) {
                // Không đưa job vào queue trước commit: worker có thể đọc khi record chưa tồn tại.
                // Nếu broker lỗi, giữ failed rõ ràng. Production cần outbox/reconciler để
                // xử lý cả crash giữa commit và dispatch; không tuyên bố exactly-once.
                try { Bus::dispatch(new CheckDraft($run->id)); }
                catch (Throwable $e) {
                    Run::whereKey($run->id)->where('status', 'queued')
                        ->update(['status' => 'failed', 'error_code' => 'queue_unavailable']);
                    report($e);
                }
            });
            return $run;
        });
    }

    public function audit(Record $record, int $actor, string $event): void
    {
        // Không ghi toàn payload/PII vào audit log. Snapshot nằm trong record có ACL.
        Audit::create(['record_id' => $record->id, 'actor_id' => $actor, 'event' => $event,
            'revision' => $record->revision, 'payload_hash' => $record->payload_hash]);
    }

    private function snapshot(Record $record): void
    {
        // Tách snapshot riêng có quyền qua parent, không dump PII vào log.
        // UNIQUE(record_id, revision) + model guard bảo vệ lịch sử qua application.
        $record->revisions()->create(['revision' => $record->revision, 'title' => $record->title,
            'payload' => $record->payload, 'payload_hash' => $record->payload_hash, 'origin' => 'captured']);
    }

    private function replay(Record $record, string $hash): Record
    {
        // Signature của request tạo là BẤT BIẾN; payload_hash sẽ thay khi sửa revision.
        // Không dùng hash hiện tại để kiểm tra replay của request tạo ban đầu.
        abort_unless($record->creation_hash !== null && hash_equals($record->creation_hash, $hash), 409,
            'Idempotency key đã dùng cho nội dung khác; không tự ghi đè.');
        return $record;
    }

    private function hash(string $title, array $payload): string
    {
        $canonical = function ($value) use (&$canonical) {
            if (!is_array($value)) return $value;
            if (!array_is_list($value)) ksort($value);
            return array_map($canonical, $value);
        };
        return hash('sha256', json_encode([$title, $canonical($payload)], JSON_THROW_ON_ERROR));
    }
}
