<?php
// Run inside the app container: php Modules/AI/Tests/verify.php
// Isolated records are rolled back. External HTTP is faked; no model downloads.
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('http://localhost'));
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n".$e->getTraceAsString()."\n"); exit(1); });

use Illuminate\Support\Facades\{DB, Http, Auth};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\AI\Models\{KnowledgeCollection, Document, DocumentVersion, Chunk, Conversation, Node, Edge};
use Modules\AI\Services\{DocumentExtractor, KnowledgeGraph, Retriever, Answerer, Ollama, VectorStore};
use Modules\AI\Http\Controllers\{CollectionController, ChatController, GraphController};
use App\Models\User;

function check(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException('FAIL: '.$label);
    echo 'PASS: '.$label.PHP_EOL;
}
function denied(callable $fn, string $label): void {
    try { $fn(); } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        check($e->getStatusCode() === 403, $label); return;
    }
    throw new RuntimeException('FAIL: '.$label);
}
function fakeReply(array $claims): void {
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::preventStrayRequests();
    Http::fake(['*/api/chat' => Http::response(['message' => ['content' => json_encode(['claims' => $claims], JSON_UNESCAPED_UNICODE)]])]);
}
DB::beginTransaction(); $file = null; $extraFiles = [];
try {
    $suffix = Str::random(10);
    $owner = User::create(['name'=>'AI verification owner','email'=>$suffix.'@ai-test.invalid','password'=>Str::random(30),'is_super_admin'=>true]);
    $outsider = User::create(['name'=>'AI verification reader','email'=>'reader-'.$suffix.'@ai-test.invalid','password'=>Str::random(30)]);
    $c = KnowledgeCollection::create(['name'=>'AI verification','owner_id'=>$owner->id]);
    $private = KnowledgeCollection::create(['name'=>'Restricted verification','owner_id'=>$outsider->id]);
    $doc = $c->documents()->create(['title'=>'Quy chế nghỉ phép']);
    $v = $doc->versions()->create(['number'=>1,'path'=>'ai-test-'.$suffix.'.md','filename'=>'quy-che.md','extension'=>'md','sha256'=>str_repeat('0',64),'status'=>'ready','embedding_model'=>config('ai.embedding_model')]);
    $doc->update(['current_version_id'=>$v->id]);
    $content = 'Nhân viên chính thức được nghỉ phép 12 ngày mỗi năm. Phòng nhân sự phê duyệt đơn nghỉ phép.';
    $chunk = $v->chunks()->create(['point_id'=>(string)Str::uuid(),'position'=>0,'page'=>3,'section'=>'Nghỉ phép năm','content'=>$content]);
    $old = $doc->versions()->create(['number'=>2,'path'=>'unused.md','filename'=>'old.md','extension'=>'md','sha256'=>str_repeat('0',64),'status'=>'ready','embedding_model'=>config('ai.embedding_model')]);
    $oldChunk = $old->chunks()->create(['point_id'=>(string)Str::uuid(),'position'=>0,'content'=>'Thông tin chưa công bố: 99 ngày phép']);
    $secretDoc = $private->documents()->create(['title'=>'Bí mật']);
    $secretVersion = $secretDoc->versions()->create(['number'=>1,'path'=>'secret.md','filename'=>'secret.md','extension'=>'md','sha256'=>str_repeat('0',64),'status'=>'ready']);
    $secretChunk = $secretVersion->chunks()->create(['point_id'=>(string)Str::uuid(),'position'=>0,'content'=>'Nội dung không được phép']);
    $secretDoc->update(['current_version_id'=>$secretVersion->id]);

    denied(fn()=>$c->authorizeRead($outsider), 'outsider cannot read collection');
    $c->members()->attach($outsider->id);
    $c->authorizeRead($outsider);
    denied(fn()=>$c->authorizeManage($outsider), 'shared reader cannot upload/delete/manage');
    $c->members()->detach($outsider->id);

    $request = Request::create('/'); $request->setUserResolver(fn()=>$outsider);
    denied(fn()=>app(CollectionController::class)->source($request,$chunk), 'direct citation URL enforces collection ACL');
    denied(fn()=>app(CollectionController::class)->download($request,$v), 'direct file download enforces collection ACL');
    denied(fn()=>app(GraphController::class)->data($request,$c), 'graph endpoint enforces collection ACL');

    $extractor = app(DocumentExtractor::class);
    $file = storage_path('app/private/'.$v->path);
    if (!is_dir(dirname($file))) mkdir(dirname($file),0770,true);
    file_put_contents($file,"# Chính sách\n".$content."\n# Quy trình\nGửi đơn cho Phòng nhân sự trước khi nghỉ.");
    $units = $extractor->extract($v);
    check(count($units)===2 && $units[0]['section']==='Chính sách','Markdown preserves source sections');
    $parts = $extractor->chunks([['text'=>str_repeat('abc tiếng Việt ',300),'page'=>7,'section'=>null]]);
    check(count($parts)>1 && $parts[1]['page']===7 && mb_check_encoding($parts[1]['content'],'UTF-8'),'chunking preserves Unicode and page provenance');
    $md=app(\Modules\AI\Services\MarkdownView::class);$fence=str_repeat(chr(96),3);
    $html=$md->render("# Tiêu đề\n\n- **Nội dung**\n\n| Cột A | Cột B |\n| --- | --- |\n| 1 | 2 |\n\n".$fence."php\nprint('ok');\n".$fence);
    check(str_contains($html,'<h1>Tiêu đề</h1>')&&str_contains($html,'<strong>Nội dung</strong>')&&str_contains($html,'<table>')&&str_contains($html,'<pre>'),'Markdown renders headings, lists, tables, and code');
    $html=$md->render('<script>alert(1)</script>'."\n\n".'[x](javascript:alert%281%29)'."\n\n".'![secret](https://tracker.invalid/pixel)');
    check(!str_contains($html,'<script')&&!str_contains($html,'href="javascript:')&&!str_contains($html,'<img'),'Markdown blocks HTML scripts, unsafe links, and remote tracking images');
    $html=$md->render('Bằng chứng [1].'."\n\n".$fence."\n[1]\n".$fence,[['number'=>1]],42);
    check(substr_count($html,'class="ai-inline-citation"')===1&&str_contains($html,'#citation-42-1'),'citations remain clickable without modifying code blocks');
    $chunked=$extractor->chunks([['page'=>2,'section'=>'Mục mẫu','text'=>"# Một\n\n- Dòng một\n- Dòng hai\n\n".$fence."php\n# inside code\nprint('test');\n".$fence]]);
    check(count($chunked)===1&&$chunked[0]['format']==='markdown'&&str_contains($chunked[0]['content'],'# inside code'),'Markdown-aware chunks preserve fenced code and list structure');
    $docxPath='ai-test-'.$suffix.'.docx'; $extraFiles[]=storage_path('app/private/'.$docxPath);
    $zip=new ZipArchive; $zip->open(end($extraFiles),ZipArchive::CREATE|ZipArchive::OVERWRITE);
    $zip->addFromString('word/document.xml','<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Quy định nghỉ phép dành cho nhân viên chính thức.</w:t></w:r></w:p><w:p><w:r><w:t>Phòng Nhân sự phê duyệt đơn.</w:t></w:r></w:p></w:body></w:document>');$zip->close();
    $docx=new DocumentVersion(['path'=>$docxPath,'extension'=>'docx']);
    $docxUnits=$extractor->extract($docx);
    check(count($docxUnits)===2 && $docxUnits[0]['page']===null && $docxUnits[1]['section']==='Đoạn 2','DOCX preserves paragraph citations without fabricated page numbers');
    $pdfPath='ai-test-'.$suffix.'.pdf'; $extraFiles[]=storage_path('app/private/'.$pdfPath);
    $objects=[
      '<< /Type /Catalog /Pages 2 0 R >>',
      '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
      '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 600 800] /Resources << /Font << /F1 5 0 R >> >> /Contents 6 0 R >>',
      '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 600 800] /Resources << /Font << /F1 5 0 R >> >> /Contents 7 0 R >>',
      '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    foreach(['Policy page one: annual leave is 12 days.','Policy page two: HR approves leave requests.'] as $line){
        $stream='BT /F1 12 Tf 50 750 Td ('.$line.') Tj ET';
        $objects[]="<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream";
    }
    $pdf="%PDF-1.4\n";$offsets=[0];
    foreach($objects as $i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}
    $start=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
    foreach(array_slice($offsets,1) as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
    $pdf.="trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$start."\n%%EOF";
    file_put_contents(end($extraFiles),$pdf);
    $pdfUnits=$extractor->extract(new DocumentVersion(['path'=>$pdfPath,'extension'=>'pdf']));
    check(count($pdfUnits)===2 && $pdfUnits[1]['page']===2 && str_contains($pdfUnits[1]['text'],'HR approves'),'PDF extraction retains actual page provenance');
    $graph = app(KnowledgeGraph::class); $graph->structure($v);
    check(Node::where('version_id',$v->id)->where('kind','chunk')->exists(),'structural graph maps source chunks');

    Http::preventStrayRequests();
    Http::fake([
        '*/api/embed'=>Http::response(['embeddings'=>[array_fill(0,1024,0.1)]]),
        '*/points/query'=>Http::response(['result'=>['points'=>[
            ['payload'=>['chunk_id'=>$secretChunk->id],'score'=>0.99],
            ['payload'=>['chunk_id'=>$oldChunk->id],'score'=>0.98],
            ['payload'=>['chunk_id'=>$chunk->id],'score'=>0.9],
        ]]]),
    ]);
    $retrieved = app(Retriever::class)->retrieve($c,$owner,'Nhân viên có bao nhiêu ngày nghỉ phép?');
    check($retrieved->pluck('id')->all()===[$chunk->id],'retrieval rejects stale/unpublished and foreign vector payloads');
    check(Http::recorded(fn($req)=>str_ends_with($req->url(),'/points/query') && $req['filter']['must'][0]['match']['any']===[$v->id])->isNotEmpty(),
        'vector retrieval scoped to published versions');

    fakeReply([['text'=>'Nhân viên chính thức được nghỉ phép 12 ngày mỗi năm.','evidence'=>[['id'=>1,'quote'=>'được nghỉ phép 12 ngày mỗi năm']]]]);
    $answer = app(Answerer::class)->answer('Có bao nhiêu ngày phép?',collect([$chunk]));
    check($answer['status']==='complete' && str_contains($answer['content'],'[1]') && $answer['citations'][0]['chunk_id']===$chunk->id,'valid answer links verified quote to exact chunk');
    fakeReply([['text'=>'Thông tin sai nguồn','evidence'=>[['id'=>99,'quote'=>'được nghỉ phép 12 ngày mỗi năm']]]]);
    check(app(Answerer::class)->answer('?',collect([$chunk]))['status']==='abstained','fabricated citation id fails closed');
    fakeReply([['text'=>'Nhân viên có 99 ngày phép','evidence'=>[['id'=>1,'quote'=>'99 ngày phép']]]]);
    check(app(Answerer::class)->answer('?',collect([$chunk]))['status']==='abstained','fabricated evidence quote fails closed');
    check(app(Answerer::class)->answer('?',collect())['status']==='abstained','no retrieved evidence produces abstention');
    fakeReply([
        ['text'=>'Nguồn 1 quy định 12 ngày.','evidence'=>[['id'=>1,'quote'=>'nghỉ phép 12 ngày mỗi năm']]],
        ['text'=>'Nguồn 2 ghi 99 ngày; hai nguồn đang mâu thuẫn.','evidence'=>[['id'=>2,'quote'=>'99 ngày phép']]],
    ]);
    check(count(app(Answerer::class)->answer('So sánh',collect([$chunk,$oldChunk]))['citations'])===2,'conflicting evidence retains distinct citations');
    fakeReply([['text'=>'Đáp án không có chứng cứ','evidence'=>[]]]);
    check(app(Answerer::class)->answer('?',collect([$chunk]))['status']==='abstained','unsupported uncited claims are rejected');

    $req = Request::create('/'); $req->setUserResolver(fn()=>$owner);
    $data = app(GraphController::class)->data($req,$c)->getData(true);
    check(!in_array($secretChunk->id,array_filter(array_column($data['nodes'],'chunk_id'))),'graph data excludes other collections');
    $conv = Conversation::create(['collection_id'=>$c->id,'user_id'=>$owner->id,'title'=>'Verify history']);
    $conv->messages()->create(['role'=>'assistant','content'=>'Obsolete answer','citations'=>[['chunk_id'=>$oldChunk->id]]]);
    $req = Request::create('/','GET',['conversation'=>$conv->id]);$req->setUserResolver(fn()=>$owner);
    $view = app(ChatController::class)->index($req,$c);
    check($view->getData()['messages']->first()->citations===[],'chat history invalidates superseded citations');

    // Render every screen with real middleware, bindings, and Blade templates.
    Auth::guard('web')->setUser($owner);
    foreach (['/modules/ai','/modules/ai/collections/'.$c->id,'/modules/ai/collections/'.$c->id.'/tree','/modules/ai/collections/'.$c->id.'/chat',
        '/modules/ai/collections/'.$c->id.'/graph','/modules/ai/sources/'.$chunk->id,'/modules/ai/settings'] as $url) {
        $response = $kernel->handle(Request::create($url,'GET'));
        check($response->getStatusCode()===200,'HTTP 200 '.$url);
    }
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::preventStrayRequests();
    Http::fake([
        '*/api/embed'=>Http::response(['embeddings'=>[array_fill(0,1024,0.1),array_fill(0,1024,0.2)]]),
        '*/points/delete*'=>Http::response(['status'=>'ok']),
        '*/points*'=>Http::response(['status'=>'ok']),
        '*/collections/*'=>Http::response(['result'=>['config'=>['params'=>['vectors'=>['size'=>1024]]]]]),
    ]);
    $next = $doc->versions()->create(['number'=>3,'path'=>$v->path,'filename'=>'next.md','extension'=>'md','sha256'=>hash_file('sha256',$file)]);
    (new \Modules\AI\Jobs\IndexDocument($next->id))->handle($extractor,app(Ollama::class),app(VectorStore::class),$graph);
    check($next->fresh()->status==='ready' && $doc->fresh()->current_version_id===$next->id,'index pipeline publishes new version only after embeddings and graph structure succeed');
    $response=$kernel->handle(Request::create('/modules/ai/versions/'.$next->id.'/read','GET'));
    check($response->getStatusCode()===200&&str_contains($response->getContent(),'ai-markdown'),'private Markdown reader renders converted version');
    $reader=new \Modules\AI\Http\Controllers\ReaderController;
    $request=Request::create('/');$request->setUserResolver(fn()=>$outsider);
    denied(fn()=>$reader->show($request,$next->fresh(),app(\Modules\AI\Services\MarkdownDocument::class)),'Markdown reader enforces collection ACL');
    denied(fn()=>$reader->download($request,$next->fresh(),app(\Modules\AI\Services\MarkdownDocument::class)),'Markdown download enforces collection ACL');
    denied(fn()=>app(CollectionController::class)->tree($request,$c),'lazy tree endpoint enforces collection ACL');
    $count=$next->chunks()->count();
    (new \Modules\AI\Jobs\IndexDocument($next->id))->handle($extractor,app(Ollama::class),app(VectorStore::class),$graph);
    check($next->chunks()->count()===$count,'duplicate index job is idempotent');
    Http::swap(new Illuminate\Http\Client\Factory);
    Http::preventStrayRequests();
    Http::fake(['*/api/embed'=>Http::response(['error'=>'test outage'],503),
        '*/points/delete*'=>Http::response(['status'=>'ok']),
        '*/collections/*'=>Http::response(['result'=>['config'=>['params'=>['vectors'=>['size'=>1024]]]]])]);
    $failure=$doc->versions()->create(['number'=>4,'path'=>$v->path,'filename'=>'failed.md','extension'=>'md','sha256'=>hash_file('sha256',$file)]);
    (new \Modules\AI\Jobs\IndexDocument($failure->id))->handle($extractor,app(Ollama::class),app(VectorStore::class),$graph);
    check($failure->fresh()->status==='failed' && $doc->fresh()->current_version_id===$next->id,'embedding outage leaves previous published version available');
    $request=Request::create('/','DELETE');$request->setUserResolver(fn()=>$owner);
    app(CollectionController::class)->destroy($request,$doc->fresh());
    check(!Document::find($doc->id) && !Chunk::where('version_id',$next->id)->exists() &&
        !Edge::whereIn('source_id',Node::where('version_id',$next->id)->pluck('id'))->exists(),'document deletion removes version sources and structural graph');
    $uploadTmp=tempnam(sys_get_temp_dir(),'ai-upload-');file_put_contents($uploadTmp,'# Upload verification'."\n".str_repeat('Document upload fixture. ',5));
    $uploaded=new Illuminate\Http\UploadedFile($uploadTmp,'verification.md','text/plain',null,true);
    $request=Request::create('/modules/ai/collections/'.$c->id.'/documents','POST',['title'=>'Uploaded verification'],[],['file'=>$uploaded]);
    $request->setUserResolver(fn()=>$owner);
    app(CollectionController::class)->upload($request,$c);
    $uploadedDoc=$c->documents()->where('title','Uploaded verification')->firstOrFail();
    $uploadedVersion=$uploadedDoc->versions()->firstOrFail();
    $extraFiles[]=storage_path('app/private/'.$uploadedVersion->path);
    check($uploadedVersion->status==='pending' && $uploadedDoc->current_version_id===null &&
        is_file(end($extraFiles)) && hash_equals($uploadedVersion->sha256,hash_file('sha256',end($extraFiles))),'file upload stores a private, hashed, pending version for the queue');
    Auth::guard('web')->forgetUser();
    echo "All AI verification checks passed.\n";
} finally {
    DB::rollBack();
    if ($file) @unlink($file);
    foreach($extraFiles as $extra) @unlink($extra);
}
