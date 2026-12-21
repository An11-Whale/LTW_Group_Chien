<?php
namespace Modules\AI\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\AI\Models\DocumentVersion;
use Modules\AI\Services\MarkdownDocument;
use Throwable;
class ConvertMarkdown implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 120;
    public bool $failOnTimeout = true;
    public function __construct(public int $versionId) { $this->onQueue('ai'); }
    public function handle(MarkdownDocument $documents): void
    {
        if (!DocumentVersion::whereKey($this->versionId)->where('markdown_status', 'queued')
            ->update(['markdown_status' => 'processing'])) return;
        try {
            $version = DocumentVersion::with('document')->find($this->versionId);
            if ($version) $documents->prepare($version);
        } catch (Throwable $e) { $this->failed($e); report($e); }
    }
    public function failed(?Throwable $e): void
    {
        DocumentVersion::whereKey($this->versionId)->update(['markdown_status' => 'failed',
            'markdown_error' => 'Không chuyển đổi được tài liệu. Kiểm tra file nguồn hoặc OCR rồi thử lại.']);
    }
}
