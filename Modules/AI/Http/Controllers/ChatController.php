<?php
namespace Modules\AI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\AI\Models\{KnowledgeCollection, Conversation, Chunk};
use Modules\AI\Jobs\AnswerQuestion;

class ChatController
{
    public function index(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        $conversations = Conversation::where('collection_id', $collection->id)->where('user_id', $request->user()->id)->latest()->limit(30)->get();
        $conversation = $request->filled('conversation')
            ? $conversations->firstWhere('id', (int)$request->input('conversation')) : $conversations->first();
        if ($request->filled('conversation')) abort_unless($conversation, 404);
        if ($request->boolean('new')) $conversation = null;
        $messages = $conversation ? $conversation->messages()->orderBy('id')->get() : collect();
        foreach ($messages as $message) {
            foreach ($message->citations ?? [] as $citation) {
                $chunk = Chunk::with('version.document')->find($citation['chunk_id']);
                if (!$chunk || $chunk->version->document->current_version_id != $chunk->version_id) {
                    $message->content = 'Nguồn của câu trả lời này đã thay đổi hoặc bị xóa. Hãy hỏi lại để dùng phiên bản hiện hành.';
                    $message->citations = []; break;
                }
            }
        }
        return view('ai::chat', compact('collection', 'conversations', 'conversation', 'messages'));
    }
    public function ask(Request $request, KnowledgeCollection $collection)
    {
        $collection->authorizeRead($request->user());
        $values = $request->validate(['question' => 'required|string|max:2000', 'conversation_id' => 'nullable|integer']);
        $c = DB::transaction(function () use ($request, $collection, $values) {
            $c = !empty($values['conversation_id'])
                ? Conversation::where('user_id', $request->user()->id)->where('collection_id', $collection->id)->lockForUpdate()->findOrFail($values['conversation_id'])
                : Conversation::create(['collection_id' => $collection->id, 'user_id' => $request->user()->id, 'title' => mb_substr($values['question'], 0, 150)]);
            abort_if($c->messages()->where('status', 'pending')->exists(), 409, 'Hãy chờ câu trả lời đang xử lý.');
            $q = $c->messages()->create(['role' => 'user', 'content' => $values['question']]);
            $a = $c->messages()->create(['role' => 'assistant', 'content' => 'Đang tìm tài liệu và tạo câu trả lời…', 'status' => 'pending']);
            $c->touch();
            AnswerQuestion::dispatch($c->id, $q->id, $a->id)->afterCommit();
            return $c;
        });
        return redirect()->route('ai.chat', ['collection' => $collection, 'conversation' => $c->id]);
    }
}
