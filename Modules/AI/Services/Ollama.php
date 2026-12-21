<?php
namespace Modules\AI\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Ollama
{
    public function __construct(private Settings $settings) {}
    private function client()
    {
        return Http::baseUrl(rtrim($this->settings->get('ollama_url'), '/'))
            ->connectTimeout(5)->timeout(config('ai.timeout'))->acceptJson();
    }
    public function models(): array
    {
        return array_column($this->client()->get('/api/tags')->throw()->json('models') ?? [], 'name');
    }
    public function embed(array $texts): array
    {
        $vectors = $this->client()->post('/api/embed', [
            'model' => $this->settings->get('embedding_model'), 'input' => $texts,
            'truncate' => false, 'keep_alive' => '5m',
        ])->throw()->json('embeddings');
        if (!is_array($vectors) || count($vectors) !== count($texts)) {
            throw new RuntimeException('Ollama trả về số lượng embedding không hợp lệ.');
        }
        foreach ($vectors as $vector) {
            if (count($vector) !== config('ai.embedding_dimensions') ||
                count(array_filter($vector, 'is_numeric')) !== count($vector)) {
                throw new RuntimeException('Embedding không khớp kích thước chỉ mục.');
            }
        }
        return $vectors;
    }
    public function json(string $system, string $prompt): array
    {
        $content = $this->client()->post('/api/chat', [
            'model' => $this->settings->get('chat_model'), 'stream' => false, 'format' => 'json',
            'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
            'options' => ['temperature' => 0, 'num_ctx' => 8192, 'num_predict' => 1600],
            'keep_alive' => '5m',
        ])->throw()->json('message.content');
        $result = json_decode($content ?? '', true);
        if (!is_array($result)) throw new RuntimeException('Qwen trả về nội dung không đúng JSON.');
        return $result;
    }
}
