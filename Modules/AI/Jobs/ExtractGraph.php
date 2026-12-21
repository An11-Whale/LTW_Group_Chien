<?php
namespace Modules\AI\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\AI\Models\DocumentVersion;
use Modules\AI\Services\{KnowledgeGraph, Ollama};
use Throwable;
class ExtractGraph implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 1200;
    public bool $failOnTimeout = true;
    public function __construct(public int $versionId) { $this->onQueue('ai-graph'); }
    public function handle(KnowledgeGraph $graph, Ollama $ollama): void
    {
        if (!DocumentVersion::whereKey($this->versionId)->where('graph_status', 'pending')
            ->where('status', 'ready')->update(['graph_status' => 'indexing'])) return;
        try {
            $v = DocumentVersion::with('document')->find($this->versionId);
            if (!$v) return;
            $graph->extract($v, $ollama);
            $v->update(['graph_status' => 'ready', 'graph_error' => null]);
        } catch (Throwable $e) { $this->failed($e); report($e); }
    }
    public function failed(?Throwable $e): void
    {
        DocumentVersion::whereKey($this->versionId)->update([
            'graph_status' => 'failed', 'graph_error' => 'Chưa trích xuất được quan hệ. Hỏi đáp từ đoạn nguồn vẫn hoạt động.',
        ]);
    }
}
