<?php

namespace Modules\Sign\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Sign\Services\WorkflowService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/** Chạy trên queue "default". Chạy lại nhiều lần vẫn chỉ tạo một bộ chứng cứ. */
class CompleteSignDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 120;
    public array $backoff = [10, 60];

    public function __construct(public int $documentId) {}

    public function handle(WorkflowService $workflow): void
    {
        // Hồ sơ có thể đã bị thu hồi hoặc từ chối sau khi job được xếp hàng.
        $status = DB::table('sign_documents')->where('id', $this->documentId)->value('status');
        if (in_array($status, WorkflowService::OPEN, true)) {
            $workflow->complete($this->documentId);
        }
    }

    /** Laravel gọi một lần khi job bị đánh dấu thất bại (hết số lần thử, timeout...). */
    public function failed(?Throwable $e): void
    {
        // Chỉ đưa ra thông báo nghiệp vụ; lỗi hệ thống nằm ở log và failed_jobs, không trả cho người dùng.
        $cause = $e instanceof HttpException ? $e->getMessage() : 'Lỗi hệ thống khi xử lý.';

        app(WorkflowService::class)->recordFailure(
            $this->documentId,
            $this->job?->uuid() ?? (string) Str::uuid(),
            "Chưa hoàn tất được hồ sơ: {$cause} Hãy kiểm tra rồi bấm hoàn tất lại.",
        );
    }
}
