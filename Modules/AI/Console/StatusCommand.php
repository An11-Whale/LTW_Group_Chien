<?php
namespace Modules\AI\Console;
use Illuminate\Console\Command;
use Modules\AI\Services\{Ollama, VectorStore, Settings};
class StatusCommand extends Command
{
    protected $signature = 'ai:status';
    protected $description = 'Check Ollama models and Qdrant connectivity';
    public function handle(Ollama $ollama, VectorStore $vectors, Settings $settings): int
    {
        $ready = true;
        try {
            $models = $ollama->models();
            $this->info('Ollama: '.implode(', ', $models));
            foreach (['chat_model','embedding_model'] as $key) {
                $name = $settings->get($key);
                if (!in_array($name, $models) && !in_array($name.':latest', $models)) {
                    $ready = false; $this->error('Missing model: '.$name);
                }
            }
        } catch (\Throwable $e) { $ready = false; $this->error('Ollama unavailable'); }
        try { if (!$vectors->healthy()) throw new \RuntimeException(); $this->info('Qdrant: healthy'); }
        catch (\Throwable $e) { $ready = false; $this->error('Qdrant unavailable'); }
        return $ready ? self::SUCCESS : self::FAILURE;
    }
}
