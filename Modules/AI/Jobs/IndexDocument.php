<?php
namespace Modules\AI\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AI\Models\{DocumentVersion, Document, Chunk};
use Modules\AI\Services\{DocumentExtractor, Ollama, VectorStore, KnowledgeGraph};
use Throwable;

class IndexDocument implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 1200;
    public bool $failOnTimeout = true;
    public function __construct(public int $versionId) { $this->onQueue('ai'); }

    public function handle(DocumentExtractor $extractor, Ollama $ollama, VectorStore $vectors, KnowledgeGraph $graph): void
    {
        $token = (string) Str::uuid();
        if (!DocumentVersion::whereKey($this->versionId)->where('status', 'pending')
            ->update(['status' => 'indexing', 'error' => null, 'run_token' => $token])) return;
        try {
            $version = DocumentVersion::with('document.collection')->findOrFail($this->versionId);
            if (!hash_equals($version->sha256, hash_file('sha256', storage_path('app/private/'.$version->path)))) {
                throw new \RuntimeException('File nguồn đã thay đổi.');
            }
            $units = app(\Modules\AI\Services\MarkdownDocument::class)->prepare($version);
            $parts = $extractor->chunks($units);
            $vectors->ensure(); $vectors->deleteVersion($version->id);
            $graph->purgeVersion($version->id);
            foreach (array_chunk($parts, 8, true) as $batch) {
                if (!DocumentVersion::whereKey($version->id)->where('run_token', $token)->exists()) return;
                $embeddings = $ollama->embed(array_column($batch, 'content'));
                $points = DB::transaction(function () use ($version, $token, $batch, $embeddings) {
                if (!Document::lockForUpdate()->find($version->document_id) ||
                    !DocumentVersion::whereKey($version->id)->where('run_token', $token)->exists()) return [];
                $points = []; $i = 0;
                foreach ($batch as $position => $part) {
                    $chunk = Chunk::create(['version_id' => $version->id, 'point_id' => (string) Str::uuid(), 'position' => $position, ...$part]);
                    $points[] = ['id' => $chunk->point_id, 'vector' => $embeddings[$i++], 'payload' => [
                        'chunk_id' => $chunk->id, 'version_id' => $version->id, 'collection_id' => $version->document->collection_id,
                    ]];
                }
                return $points;
                });
                if (!$points) return;
                $vectors->upsert($points);
            }
            DB::transaction(function () use ($version, $token, $parts, $graph) {
                $document = Document::lockForUpdate()->find($version->document_id);
                $locked = DocumentVersion::lockForUpdate()->find($version->id);
                if (!$document || !$locked || $locked->run_token !== $token || $locked->status !== 'indexing') return;
                $graph->structure($locked);
                $locked->update(['status' => 'ready', 'chunk_count' => count($parts),
                    'embedding_model' => config('ai.embedding_model')]);
                $current = $document->currentVersion;
                if (!$current || $locked->number > $current->number) $document->update(['current_version_id' => $locked->id]);
                ExtractGraph::dispatch($locked->id)->afterCommit();
            });
        } catch (Throwable $e) {
            DocumentVersion::whereKey($this->versionId)->where('run_token', $token)
                ->update(['status' => 'failed', 'error' => 'Lập chỉ mục thất bại: '.class_basename($e).'. Kiểm tra Ollama/Qdrant, định dạng tài liệu rồi thử lại.']);
            report($e);
        }
    }
    public function failed(?Throwable $e): void
    {
        DocumentVersion::whereKey($this->versionId)->whereIn('status', ['pending', 'indexing'])
            ->update(['status' => 'failed', 'error' => 'Tác vụ bị dừng hoặc quá thời gian. Có thể thử lại.']);
    }
}
