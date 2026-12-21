<?php
namespace Modules\AI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\AI\Models\{KnowledgeCollection, Document, DocumentVersion, Chunk, Node};
use Modules\AI\Jobs\{IndexDocument, DeleteVectors, ExtractGraph};

class CollectionController
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:150']);
        $query = KnowledgeCollection::readable($request->user())->withCount('documents');
        if ($request->filled('q')) $query->where(fn($q) => $q->whereLike('name', '%'.$request->input('q').'%')
            ->orWhereHas('documents', fn($d) => $d->whereLike('title', '%'.$request->input('q').'%')));
        return view('ai::index', ['collections' => $query->latest()->paginate(20)->withQueryString()]);
    }
    public function tree(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        $documents = $collection->documents()->with(['versions' => fn($q) => $q->orderByDesc('number')])
            ->orderBy('title')->limit(101)->get();
        return view('ai::tree-documents', ['collection' => $collection, 'documents' => $documents->take(100), 'limited' => $documents->count()>100]);
    }
    public function store(Request $request)
    {
        $values = $request->validate(['name' => 'required|string|max:150', 'description' => 'nullable|string|max:2000']);
        $collection = KnowledgeCollection::create(['owner_id' => $request->user()->id, ...$values]);
        return redirect()->route('ai.collections.show', $collection);
    }
    public function show(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        return view('ai::collection', ['collection' => $collection,
            'documents' => $collection->documents()->with(['versions' => fn ($q) => $q->orderByDesc('number')])->latest()->paginate(20),
            'canManage' => $request->user()->is_super_admin || $collection->owner_id === $request->user()->id,
            'members' => $collection->members()->pluck('email')->all(),
        ]);
    }
    public function share(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeManage($request->user());
        $values = $request->validate(['emails' => 'nullable|string|max:4000']);
        $emails = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $values['emails'] ?? ''))));
        $users = \App\Models\User::whereIn('email', $emails)->get();
        if (count($emails) !== $users->count()) return back()->withErrors(['emails' => 'Có email chưa tồn tại hoặc bị lặp.']);
        $collection->members()->sync($users->pluck('id'));
        foreach ($users as $user) $user->givePermissionTo('access AI');
        return back()->with('status', 'Đã cập nhật người được đọc bộ tài liệu.');
    }
    public function upload(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeManage($request->user());
        $values = $request->validate([
            'title' => 'nullable|string|max:200', 'document_id' => 'nullable|integer',
            'file' => ['required', 'file', 'extensions:pdf,docx,txt,md', 'max:'.config('ai.max_upload_kb')],
        ]);
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (strlen($file->getClientOriginalName()) > 240) return back()->withErrors(['file' => 'Tên file quá dài.']);
        $directory = storage_path('app/private/ai/'.$collection->id);
        if (!is_dir($directory)) mkdir($directory, 0770, true);
        $filename = Str::uuid().'.'.$extension;
        $file->move($directory, $filename);
        $path = 'ai/'.$collection->id.'/'.$filename;
        try {
            $version = DB::transaction(function () use ($collection, $values, $extension, $file, $path, $directory, $filename) {
                $doc = !empty($values['document_id'])
                    ? $collection->documents()->lockForUpdate()->findOrFail($values['document_id'])
                    : $collection->documents()->create(['title' => ($values['title'] ?? null) ?: mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 200)]);
                $version = $doc->versions()->create(['number' => ($doc->versions()->max('number') ?? 0) + 1,
                    'path' => $path, 'filename' => $file->getClientOriginalName(), 'extension' => $extension,
                    'sha256' => hash_file('sha256', $directory.'/'.$filename)]);
                IndexDocument::dispatch($version->id)->afterCommit();
                return $version;
            });
        } catch (\Throwable $e) { @unlink(storage_path('app/private/'.$path)); throw $e; }
        return back()->with('status', 'Đã nhận phiên bản '.$version->number.'. Đang chờ lập chỉ mục.');
    }
    public function retry(Request $request, DocumentVersion $version)
    {
        $version->document->collection->authorizeManage($request->user());
        if ($request->boolean('graph')) {
            abort_unless($version->status === 'ready' && $version->graph_status === 'failed', 409);
            $version->update(['graph_status' => 'pending', 'graph_error' => null]);
            ExtractGraph::dispatch($version->id);
        } else {
            abort_unless($version->status === 'failed', 409);
            $version->update(['status' => 'pending', 'error' => null]);
            IndexDocument::dispatch($version->id);
        }
        return back()->with('status', 'Đã đưa tác vụ vào hàng đợi.');
    }
    public function reindex(Request $request, Document $document)
    {
        $document->collection->authorizeManage($request->user());
        DB::transaction(function () use ($document) {
            $doc = Document::lockForUpdate()->findOrFail($document->id);
            $source = $doc->versions()->orderByDesc('number')->firstOrFail();
            $v = $doc->versions()->create([
                'number' => $source->number + 1, 'path' => $source->path, 'filename' => $source->filename,
                'extension' => $source->extension, 'sha256' => $source->sha256,
            ]);
            IndexDocument::dispatch($v->id)->afterCommit();
        });
        return back()->with('status', 'Đang lập chỉ mục lại thành phiên bản mới.');
    }
    public function destroy(Request $request, Document $document)
    {
        $document->collection->authorizeManage($request->user());
        $cid = $document->collection_id;
        $versions = DB::transaction(function () use ($document) {
            $document = Document::lockForUpdate()->findOrFail($document->id);
            $versions = $document->versions()->get();
            foreach ($versions as $version) app(\Modules\AI\Services\KnowledgeGraph::class)->purgeVersion($version->id);
            $documentNodes = Node::where('collection_id', $document->collection_id)
                ->where('node_key', hash('sha256', 'document:'.$document->id))->pluck('id');
            \Modules\AI\Models\Edge::whereIn('source_id', $documentNodes)->orWhereIn('target_id', $documentNodes)->delete();
            Node::whereIn('id', $documentNodes)->delete();
            $document->update(['current_version_id' => null]);
            $document->versions()->delete();
            $document->delete();
            DeleteVectors::dispatch($versions->pluck('id')->all())->afterCommit();
            return $versions;
        });
        foreach ($versions->pluck('path')->unique() as $path) @unlink(storage_path('app/private/'.$path));
        foreach ($versions as $version) if ($version->markdown_path) {
            @unlink(storage_path('app/private/'.$version->markdown_path));
            @unlink(storage_path('app/private/'.$version->markdown_path.'.json'));
        }
        return redirect()->route('ai.collections.show', $cid)->with('status', 'Đã xóa tài liệu và vô hiệu hóa nguồn trích dẫn.');
    }
    public function source(Request $request, Chunk $chunk)
    {
        $chunk->load('version.document.collection');
        $chunk->version->document->collection->authorizeRead($request->user());
        return view('ai::source', compact('chunk'));
    }
    public function download(Request $request, DocumentVersion $version)
    {
        $version->document->collection->authorizeRead($request->user());
        return response()->download(storage_path('app/private/'.$version->path), $version->filename, [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
