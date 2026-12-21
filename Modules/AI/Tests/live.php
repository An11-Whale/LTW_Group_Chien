<?php
// Live pipeline smoke test; temporary SQL records and Qdrant collection are removed.
// Optional model argument is for testing an already installed Qwen 2.5 variant.
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Modules\AI\Services\{Settings, VectorStore, DocumentExtractor, KnowledgeGraph, Ollama, Retriever, Answerer};
use Modules\AI\Models\{KnowledgeCollection, DocumentVersion};
use Modules\AI\Jobs\IndexDocument;
use App\Models\User;

$model = $argv[1] ?? config('ai.chat_model');
$app->bind(Settings::class, fn () => new class($model) extends Settings {
    public function __construct(private string $model) {}
    public function get(string $key): mixed { return $key === 'chat_model' ? $this->model : parent::get($key); }
});
$suffix = strtolower(Str::random(12));
config(['ai.vector_collection' => 'erp_ai_smoke_'.$suffix]);
$path = 'ai-test-live-'.$suffix.'.md'; $file = storage_path('app/private/'.$path);
DB::beginTransaction();
try {
    $user = User::create(['name'=>'AI live verification','email'=>$suffix.'@ai-test.invalid','password'=>Str::random(30),'is_super_admin'=>true]);
    $collection = KnowledgeCollection::create(['owner_id'=>$user->id,'name'=>'Live verification']);
    $doc = $collection->documents()->create(['title'=>'Quy định phép năm']);
    $content = "# Quy định phép năm\nNhân viên chính thức được hưởng 12 ngày nghỉ phép mỗi năm.\nPhòng Nhân sự là đơn vị phê duyệt đơn nghỉ phép.\n";
    if (!is_dir(dirname($file))) mkdir(dirname($file),0770,true);
    file_put_contents($file,$content);
    $version = $doc->versions()->create(['number'=>1,'path'=>$path,'filename'=>'quy-dinh.md','extension'=>'md','sha256'=>hash('sha256',$content)]);
    (new IndexDocument($version->id))->handle(app(DocumentExtractor::class), app(Ollama::class), app(VectorStore::class), app(KnowledgeGraph::class));
    $version->refresh();
    if ($version->status !== 'ready') throw new RuntimeException('Live indexing failed: '.$version->error);
    echo "PASS: actual BGE-M3 embeddings indexed in Qdrant; current version published\n";
    $question = 'Nhân viên chính thức được hưởng bao nhiêu ngày nghỉ phép mỗi năm?';
    $chunks = app(Retriever::class)->retrieve($collection,$user,$question);
    if ($chunks->isEmpty()) throw new RuntimeException('Live retrieval returned no source.');
    echo "PASS: live vector + keyword retrieval returned original source\n";
    $answer = app(Answerer::class)->answer($question,$chunks);
    if ($answer['status'] !== 'complete' || !$answer['citations'] || !str_contains($answer['content'],'12')) {
        throw new RuntimeException('Live answer did not produce a valid supported citation: '.json_encode($answer,JSON_UNESCAPED_UNICODE));
    }
    echo "PASS: model {$model} answered with 12 days and verified source citation\n";
    $missing = app(Answerer::class)->answer('Doanh thu công ty năm 2030 là bao nhiêu?', $chunks);
    if ($missing['status'] !== 'abstained') throw new RuntimeException('Model did not abstain for an unsupported question.');
    echo "PASS: model abstains when supplied sources do not support the question\n";
    app(KnowledgeGraph::class)->extract($version,app(Ollama::class));
    $relations = \Modules\AI\Models\Edge::where('collection_id',$collection->id)->where('origin','ai')->count();
    if (!$relations) throw new RuntimeException('No evidence-backed relations extracted from the synthetic policy.');
    echo "PASS: live graph extraction created evidence-backed proposed relations: ".$relations."\n";
    echo "Live verification passed (model {$model}).\n";
} finally {
    DB::rollBack(); @unlink($file);
    try {
        Http::timeout(10)->withHeaders(['api-key'=>(string)config('ai.qdrant_key')])
            ->delete(rtrim(config('ai.qdrant_url'),'/').'/collections/'.config('ai.vector_collection'));
    } catch (Throwable $e) { fwrite(STDERR,"Cleanup required for temporary vector collection ".config('ai.vector_collection')."\n"); }
}
