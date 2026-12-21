<?php

namespace App\Training;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Job chỉ nhận ID, không serialize user/token/file hoặc tin quyền ở lúc gửi request. */
class CheckDraft implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 60;

    public function __construct(public string $runId) { $this->onQueue('examples'); }

    public function handle(Registry $registry, Drafts $drafts): void
    {
        $token = (string)Str::uuid();
        $snapshot = DB::transaction(function () use ($registry, $token) {
            $candidate = Run::find($this->runId);
            if (!$candidate) return null;
            // Cùng thứ tự khóa với Drafts::update: RECORD → RUN. Đảo thứ tự dễ deadlock.
            $record = Record::lockForUpdate()->find($candidate->record_id);
            $run = Run::lockForUpdate()->find($this->runId);
            if (!$run || !in_array($run->status, ['queued', 'running'], true)) return null;
            // Duplicate delivery không được tính lại khi lease còn sống.
            // Worker timeout=60 < lease=120 < retry_after=1500 của Compose.
            if ($run->status === 'running' && $run->updated_at->gt(now()->subSeconds(120))) return null;
            $actor = User::find($run->requested_by);
            if (!$record || !$registry->mayRun($record->module, $actor)
                || $record->owner_id !== $actor?->id || $record->revision !== $run->revision
                || !hash_equals($record->payload_hash, $run->payload_hash)) {
                $run->update(['status' => 'expired', 'error_code' => 'source_or_access_changed']);
                return null;
            }
            $revision = $record->revisions()->where('revision', $run->revision)->first();
            if (!$revision || !hash_equals($revision->payload_hash, $run->payload_hash)) {
                $run->update(['status' => 'expired', 'error_code' => 'snapshot_missing']);
                return null;
            }
            $run->update(['status' => 'running', 'run_token' => $token, 'error_code' => null]);
            // Input từ revision bất biến, không đọc một con trỏ payload mutable ở lúc tính.
            return [$record->module, $revision->payload];
        });
        if (!$snapshot) return;
        try {
            // Tính bên ngoài transaction: không giữ khóa DB khi xử lý nặng.
            // evaluate() là deterministic validation, KHÔNG được giả làm model AI.
            [$module, $payload] = $snapshot;
            $workflow = $registry->workflow($module);
            $result = $workflow->evaluate($workflow->validate($payload));
            DB::transaction(function () use ($registry, $drafts, $token, $result) {
                $candidate = Run::find($this->runId);
                if (!$candidate) return;
                $record = Record::lockForUpdate()->find($candidate->record_id);
                $run = Run::lockForUpdate()->find($this->runId);
                if (!$run || $run->status !== 'running' || $run->run_token !== $token) return;
                $actor = User::find($run->requested_by); // Fresh instance, không tái dùng permission relation cache cũ.
                // Kiểm tra lại sau tính toán: quyền hoặc revision có thể vừa thay đổi.
                if (!$record || !$registry->mayRun($record->module, $actor)
                    || $record->owner_id !== $actor?->id || $record->revision !== $run->revision
                    || !hash_equals($record->payload_hash, $run->payload_hash)) {
                    $run->update(['status' => 'expired', 'error_code' => 'source_or_access_changed']);
                    return;
                }
                $run->update(['status' => $result['issues'] ? 'needs_attention' : 'passed', 'result' => $result]);
                $drafts->audit($record, $actor->id, 'check.'.$run->status);
            });
        } catch (Throwable $e) {
            Run::whereKey($this->runId)->where('run_token', $token)->where('status', 'running')
                ->update(['status' => 'failed', 'error_code' => 'evaluation_failed']);
            report($e); // UI không nhận stack trace hoặc đường dẫn nội bộ.
        }
    }

    public function failed(?Throwable $e): void
    {
        // Không đè kết quả mới/expired. Nếu một attempt khác đang giữ lease,
        // để nó kết thúc; lease hết hạn được xử lý bởi lệnh examples:recover.
        Run::whereKey($this->runId)->where(function ($q) {
            $q->where('status', 'queued')->orWhere(function ($q) {
                $q->where('status', 'running')->where('updated_at', '<=', now()->subSeconds(120));
            });
        })->update(['status' => 'failed', 'error_code' => 'worker_failed']);
    }
}
