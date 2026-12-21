<?php
namespace Modules\AI\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\AI\Services\VectorStore;
class DeleteVectors implements ShouldQueue
{
    use Queueable;
    public int $tries = 5;
    public int $backoff = 60;
    public function __construct(public array $versionIds) { $this->onQueue('ai'); }
    public function handle(VectorStore $vectors): void
    {
        foreach ($this->versionIds as $id) $vectors->deleteVersion($id);
    }
}
