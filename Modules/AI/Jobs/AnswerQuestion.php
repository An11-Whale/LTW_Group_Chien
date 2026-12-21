<?php
namespace Modules\AI\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\AI\Models\{Conversation, Message, Chunk};
use Modules\AI\Services\{Retriever, Answerer, Settings};
use App\Models\User;
use Throwable;

class AnswerQuestion implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 480;
    public bool $failOnTimeout = true;
    public function __construct(public int $conversationId, public int $questionId, public int $answerId) { $this->onQueue('ai-chat'); }
    public function handle(Retriever $retriever, Answerer $answerer, Settings $settings): void
    {
        $c = Conversation::with('collection')->find($this->conversationId);
        $answer = Message::find($this->answerId); $question = Message::find($this->questionId);
        if (!$c || !$answer || !$question || $answer->status !== 'pending') return;
        try {
            $user = User::findOrFail($c->user_id);
            abort_unless($user->can('access AI'), 403);
            $c->collection->authorizeRead($user);
            $previous = $c->messages()->where('role', 'user')->where('id', '<', $question->id)
                ->orderByDesc('id')->limit(3)->pluck('content')->reverse()->values()->all();
            $chunks = $retriever->retrieve($c->collection, $user, $question->content);
            $result = $answerer->answer($question->content, $chunks, $previous);
            // Permissions and publication can change during model generation.
            $c->collection->authorizeRead($user->fresh());
            foreach ($chunks as $chunk) {
                $live = Chunk::with('version.document')->find($chunk->id);
                if (!$live || $live->version->document->current_version_id != $live->version_id) {
                    throw new \RuntimeException('Nguồn thay đổi trong lúc trả lời.');
                }
            }
            $answer->update([...$result, 'model' => $settings->get('chat_model')]);
        } catch (Throwable $e) { $this->failed($e); report($e); }
    }
    public function failed(?Throwable $e): void
    {
        Message::whereKey($this->answerId)->update(['status' => 'failed', 'content' =>
            'Không hoàn tất được câu trả lời. Kiểm tra trạng thái AI hoặc quyền truy cập rồi gửi lại câu hỏi.', 'citations' => []]);
    }
}
