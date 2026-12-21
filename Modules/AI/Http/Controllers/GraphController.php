<?php
namespace Modules\AI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\AI\Models\{KnowledgeCollection, Document, Chunk, Node, Edge};

class GraphController
{
    private function versions(KnowledgeCollection $collection): array
    {
        return $collection->documents()->whereNotNull('current_version_id')->pluck('current_version_id')->all();
    }
    public function index(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        $versions = $this->versions($collection);
        $nodes = Node::where('collection_id', $collection->id)
            ->where(fn ($q) => $q->whereNull('version_id')->orWhereIn('version_id', $versions))
            ->orderBy('id')->limit(300)->get();
        $chunks = Chunk::with('version.document')->whereIn('version_id', $versions)->orderBy('id')->limit(200)->get();
        $canManage = $request->user()->is_super_admin || $collection->owner_id === $request->user()->id;
        return view('ai::graph', compact('collection', 'nodes', 'chunks', 'canManage'));
    }
    public function data(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        $versions = $this->versions($collection);
        $chunkIds = Chunk::whereIn('version_id', $versions)->select('id');
        $nodes = Node::where('collection_id', $collection->id)
            ->where(fn ($q) => $q->whereNull('version_id')->orWhereIn('version_id', $versions))
            ->orderBy('id')->limit(300)->get(['id', 'kind', 'label', 'chunk_id']);
        $ids = $nodes->pluck('id');
        $edges = Edge::where('collection_id', $collection->id)->whereIn('source_id', $ids)->whereIn('target_id', $ids)
            ->whereIn('status', ['approved', 'proposed'])
            ->where(fn ($q) => $q->whereNull('evidence_chunk_id')->orWhereIn('evidence_chunk_id', $chunkIds))
            ->orderBy('id')->limit(801)->get();
        $connected = $edges->pluck('source_id')->merge($edges->pluck('target_id'))->unique();
        return response()->json(['nodes' => $nodes->whereIn('id', $connected)->values(), 'edges' => $edges->take(800),
            'limited' => $nodes->count() >= 300 || $edges->count() > 800,
            'can_manage' => $request->user()->is_super_admin || $collection->owner_id === $request->user()->id]);
    }
    public function review(Request $request, Edge $edge)
    {
        $collection = KnowledgeCollection::findOrFail($edge->collection_id);
        $collection->authorizeManage($request->user());
        $values = $request->validate(['status' => 'required|in:approved,rejected']);
        abort_unless($edge->origin === 'ai', 422);
        DB::transaction(function () use ($edge, $values) {
            $edge->update($values);
            if ($edge->relation !== 'mentions') {
                foreach ([$edge->source_id, $edge->target_id] as $nodeId) {
                    $approved = Edge::where('collection_id', $edge->collection_id)->where('status', 'approved')
                        ->where('evidence_chunk_id', $edge->evidence_chunk_id)->where('relation', '!=', 'mentions')
                        ->where(fn ($q) => $q->where('source_id', $nodeId)->orWhere('target_id', $nodeId))->exists();
                    Edge::where('collection_id', $edge->collection_id)->where('relation', 'mentions')
                        ->where('evidence_chunk_id', $edge->evidence_chunk_id)->where('target_id', $nodeId)
                        ->update(['status' => $approved ? 'approved' : 'proposed']);
                }
            }
        });
        return back()->with('status', 'Đã cập nhật quan hệ đồ thị.');
    }
    public function store(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeManage($request->user());
        $v = $request->validate(['source_id' => 'required|integer', 'target_id' => 'required|integer|different:source_id',
            'relation' => 'required|string|max:80', 'evidence_chunk_id' => 'required|integer', 'evidence_quote' => 'required|string|min:8|max:2000']);
        $allowed = Node::where('collection_id', $collection->id)
            ->where(fn ($q) => $q->whereNull('version_id')->orWhereIn('version_id', $this->versions($collection)));
        abort_unless((clone $allowed)->whereKey($v['source_id'])->exists() && (clone $allowed)->whereKey($v['target_id'])->exists(), 422);
        $chunk = Chunk::whereIn('version_id', $this->versions($collection))->findOrFail($v['evidence_chunk_id']);
        if (!str_contains($chunk->content, $v['evidence_quote'])) return back()->withErrors(['evidence_quote' => 'Đoạn chứng cứ phải xuất hiện nguyên văn trong nguồn.']);
        Edge::create(['collection_id' => $collection->id, 'origin' => 'manual', 'status' => 'approved', ...$v]);
        return back()->with('status', 'Đã tạo quan hệ có chứng cứ.');
    }
}
