<?php
namespace Modules\AI\Http\Controllers;
use Illuminate\Http\Request;
use Modules\AI\Models\DocumentVersion;
use Modules\AI\Services\MarkdownDocument;
use Modules\AI\Jobs\ConvertMarkdown;

class ReaderController
{
    public function show(Request $request, DocumentVersion $version, MarkdownDocument $documents)
    {
        $version->document->collection->authorizeRead($request->user());
        if (!$documents->available($version) && DocumentVersion::whereKey($version->id)
            ->where('markdown_status', 'pending')->update(['markdown_status' => 'queued'])) {
            ConvertMarkdown::dispatch($version->id)->afterCommit(); $version->refresh();
        }
        return view('ai::reader', ['version' => $version, 'collection' => $version->document->collection,
            'units' => $documents->units($version), 'warnings' => $version->parse_warnings ?? []]);
    }
    public function retry(Request $request, DocumentVersion $version)
    {
        $version->document->collection->authorizeRead($request->user());
        if (DocumentVersion::whereKey($version->id)->where('markdown_status', 'failed')
            ->update(['markdown_status' => 'queued', 'markdown_error' => null])) ConvertMarkdown::dispatch($version->id);
        return redirect()->route('ai.reader', $version);
    }
    public function download(Request $request, DocumentVersion $version, MarkdownDocument $documents)
    {
        $version->document->collection->authorizeRead($request->user());
        abort_unless($documents->available($version), 409, 'Bản Markdown chưa sẵn sàng.');
        return response()->download(storage_path('app/private/'.$version->markdown_path), 'document-'.$version->id.'.md', [
            'Content-Type' => 'text/markdown; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
    public function pdf(Request $request, DocumentVersion $version)
    {
        $version->document->collection->authorizeRead($request->user());
        abort_unless($version->extension === 'pdf', 404);
        return response()->file(storage_path('app/private/'.$version->path), [
            'Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
