<?php
namespace Modules\AI\Services;

use Modules\AI\Models\{Chunk, Document, KnowledgeCollection};
use App\Models\User;
use Illuminate\Support\Collection;

class Retriever
{
    public function __construct(private Ollama $ollama, private VectorStore $vectors, private KnowledgeGraph $graph) {}
    public function retrieve(KnowledgeCollection $collection, User $user, string $question): Collection
    {
        $collection->authorizeRead($user);
        $versions = Document::where('collection_id', $collection->id)->whereHas('currentVersion', fn ($q) =>
            $q->where('status', 'ready')->where('embedding_model', config('ai.embedding_model')))
            ->whereNotNull('current_version_id')->pluck('current_version_id')->map(fn ($id) => (int)$id)->all();
        if (!$versions) return collect();
        $vector = $this->ollama->embed([$question])[0];
        $hits = $this->vectors->search($vector, $versions);
        // Re-check SQL ownership/version even if the vector payload is stale.
        $semanticIds = array_column(array_column($hits, 'payload'), 'chunk_id');
        $semantic = Chunk::whereIn('version_id', $versions)->whereIn('id', $semanticIds)->pluck('id')->all();
        $semantic = array_values(array_filter($semanticIds, fn ($id) => in_array($id, $semantic)));
        $tokens = array_values(array_unique(preg_split('/[^\pL\pN]+/u', mb_strtolower($question), -1, PREG_SPLIT_NO_EMPTY)));
        $tokens = array_slice(array_values(array_filter($tokens, fn ($t) =>
            mb_strlen($t) >= 3 && !in_array($t, ['những','được','trong','không','điều','theo','bao','nhiêu','what','which','does','this','that']))), 0, 12);
        $lexical = collect();
        if ($tokens) {
            $lexical = Chunk::whereIn('version_id', $versions)->where(function ($q) use ($tokens) {
                foreach ($tokens as $token) $q->orWhereLike('content', '%'.$token.'%');
            })->orderBy('id')->limit(400)->get()->map(function ($chunk) use ($tokens) {
                $text = mb_strtolower($chunk->content);
                return ['id' => $chunk->id, 'score' => count(array_filter($tokens, fn ($t) => str_contains($text, $t)))];
            })->filter(fn ($m) => $m['score'] >= min(2, count($tokens)))->sortByDesc('score')->take(24);
        }
        $scores = [];
        foreach ([$semantic, $lexical->pluck('id')->all()] as $list) {
            foreach ($list as $rank => $id) $scores[$id] = ($scores[$id] ?? 0) + 1 / (60 + $rank + 1);
        }
        arsort($scores);
        $ids = array_slice(array_keys($scores), 0, config('ai.retrieval_limit') - 2);
        $ids = array_values(array_unique([...$ids, ...$this->graph->expand($ids, $versions)]));
        $chunks = Chunk::with('version.document')->whereIn('version_id', $versions)->whereIn('id', $ids)->get()->keyBy('id');
        return collect(array_slice($ids, 0, config('ai.retrieval_limit')))->map(fn ($id) => $chunks->get($id))->filter()->values();
    }
}
