<?php
namespace Modules\AI\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class VectorStore
{
    private function client()
    {
        return Http::baseUrl(rtrim(config('ai.qdrant_url'), '/'))->connectTimeout(5)->timeout(30)
            ->withHeaders(['api-key' => (string) config('ai.qdrant_key')])->acceptJson();
    }
    private function path(): string { return '/collections/'.config('ai.vector_collection'); }
    public function ensure(): void
    {
        $response = $this->client()->get($this->path());
        if ($response->status() === 404) {
            $created = $this->client()->put($this->path(), ['vectors' => [
                'size' => config('ai.embedding_dimensions'), 'distance' => 'Cosine',
            ]]);
            if ($created->status() !== 409) $created->throw();
        } else {
            $response->throw();
            if ((int) $response->json('result.config.params.vectors.size') !== config('ai.embedding_dimensions')) {
                throw new RuntimeException('Qdrant collection có kích thước vector không tương thích.');
            }
        }
    }
    public function upsert(array $points): void
    {
        $this->client()->put($this->path().'/points?wait=true', ['points' => $points])->throw();
    }
    public function deleteVersion(int $versionId): void
    {
        $r = $this->client()->post($this->path().'/points/delete?wait=true', [
            'filter' => ['must' => [['key' => 'version_id', 'match' => ['value' => $versionId]]]],
        ]);
        if ($r->status() !== 404) $r->throw();
    }
    public function search(array $vector, array $versionIds): array
    {
        if (!$versionIds) return [];
        $r = $this->client()->post($this->path().'/points/query', [
            'query' => $vector, 'limit' => 24, 'with_payload' => true,
            'score_threshold' => config('ai.similarity_threshold'),
            'filter' => ['must' => [['key' => 'version_id', 'match' => ['any' => array_values($versionIds)]]]],
        ]);
        if ($r->status() === 404) return [];
        return $r->throw()->json('result.points') ?? [];
    }
    public function healthy(): bool { return $this->client()->get('/healthz')->successful(); }
}
