<?php

// Dùng DB knw_test_* dùng một lần có seeder thử và máy chủ HTTP cục bộ.
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Services\AttachmentService;

require __DIR__.'/http_client.php';

const FILES = HOME.'/attachments';
$author = User::whereEmail('tacgia@erp.test')->sole();
$client = new Browser($author->email);
$other = new Browser('nguoidoc@erp.test');
verify($author->getAllPermissions()->pluck('name')->diff([
    'access Knowledge', 'knowledge.topics.create', 'knowledge.articles.create',
])->isEmpty(), 'U01 tác giả chỉ có quyền Knowledge');

function wordSample(): string
{
    $file = tempnam(sys_get_temp_dir(), 'knw');
    try {
        $doc = new ZipArchive();
        $doc->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $doc->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $doc->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $doc->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Ví dụ</w:t></w:r></w:p></w:body></w:document>');
        $doc->close();
        return file_get_contents($file);
    } finally {
        unlink($file);
    }
}

$send = fn (string $name, string $content) => $client->json(FILES, [
    'file'=>new CURLStringFile($content,$name,'application/octet-stream'), 'idempotency_key'=>uuid(),
],true);
$root = storage_path('app/private/knowledge/attachments');
$files = [
    'Tiếng Việt.txt'=>"Mẫu nội dung.\n", 'Bai.md'=>"## Ví dụ\n\nTệp giữ nguyên.",
    'Mau.pdf'=>"%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n", 'Mau.docx'=>wordSample(),
    'max.txt'=>str_repeat('a', 1048576),
];
$image = imagecreatetruecolor(5, 5);
foreach (['png','jpeg'] as $ext) {
    ob_start();
    ('image'.$ext)($image);
    $files["sample.$ext"] = ob_get_clean();
}
foreach ($files as $name=>$bytes) {
    [$status,$json] = $send($name,$bytes);
    verify($status === 200 && !str_contains($json,'storage_key') && !str_contains($json,'payload'), "U02 nhận $name");
    $row = json_decode($json);
    $url = FILES.'/versions/'.$row->id;
    $record = DB::table('knowledge_attachment_versions')->find($row->id);
    $key = strtolower($record->storage_key);
    [$direct, $response] = (new Browser())->get('/storage/knowledge/attachments/'.$key);
    verify(is_file("$root/$key") && $client->get($url)[1] === $bytes && $other->get($url)[0] === 403
        && in_array($direct, [403, 404], true) && !str_contains($response,$bytes), "U03 nội dung chính xác, tải riêng $name");
}
$before = DB::table('knowledge_attachment_versions')->count();
verify($client->json(FILES, [
    'file'=>new CURLStringFile('Nội dung','a.txt','text/plain'),
    'owner_id'=>9999, 'idempotency_key'=>uuid(),
],true)[0] === 422, 'U04 từ chối tự chỉ định chủ tệp');
foreach (['fake.png'=>'text','fake.pdf'=>"not a pdf", 'fake.docx'=>'not a zip',
    'empty.txt'=>'','big.txt'=>str_repeat('b',1048577), 'file.php'=>'text', 'wrong.jpg'=>$files['sample.png']] as $name=>$bytes) {
    verify($send($name,$bytes)[0] === 422, "U04 từ chối $name");
}
verify($before === DB::table('knowledge_attachment_versions')->count()
    && $client->post(FILES, [], false)[0] === 419, 'U05 không ghi tệp lỗi, không cho phép thiếu CSRF');
$stored = file_get_contents("$root/$key");
try {
    file_put_contents("$root/$key", 'wrong');
    $topic = app(\Modules\Knowledge\Services\TopicService::class)->create($author, [
        'name'=>'Kiểm tra tệp '.uuid(), 'idempotency_key'=>uuid(),
    ]);
    $status = $client->json(ARTICLE, [
        'title'=>'Tệp lỗi', 'topic_id'=>$topic->id, 'content'=>'Kiểm tra tệp trước khi lưu.',
        'files'=>[$row->id], 'idempotency_key'=>uuid(),
    ])[0];
    verify($client->get($url)[0] === 409 && $status === 422, 'U06 chặn tải và gắn tệp sai checksum');
} finally {
    file_put_contents("$root/$key",$stored);
}
$author->revokePermissionTo('knowledge.articles.create');
try {
    verify($client->get($url)[0] === 403 && $send('a.txt','private')[0] === 403, 'U07 mất quyền không thể tải hoặc đọc');
} finally {
    $author->givePermissionTo('knowledge.articles.create');
}
$counts = fn () => [count(glob($root.'/*')), DB::table('knowledge_attachments')->count(),
    DB::table('knowledge_attachment_versions')->count(), DB::table('knowledge_audits')->count()];
$before = $counts();
$armed = true;
DB::connection()->beforeExecuting(function ($sql) use (&$armed) {
    if ($armed && str_starts_with(strtolower($sql), 'insert into') && str_contains($sql,'knowledge_audits')) {
        $armed = false;
        throw new RuntimeException('file-audit');
    }
});
$input = UploadedFile::fake()->createWithContent('example.txt', 'Tệp kiểm tra hoàn tác');
$service = app(AttachmentService::class);
$request = uuid();
try {
    $service->upload($author->fresh(),$input,$request,null,null);
    verify(false, 'U08 phải dừng khi ghi nhật ký thất bại');
} catch (RuntimeException $e) {
    verify($e->getMessage() === 'file-audit' && $counts() === $before, 'U08 rollback DB và dọn tệp khi lỗi audit');
}
$ok = $service->upload($author->fresh(),$input,$request,null,null);
verify($ok->revision == 1 && DB::table('knowledge_audits')->where('request_key',$request)
    ->where('subject_id',$ok->attachment_id)->where('event','attachment.uploaded')->count() === 1, 'U09 gửi lại sau lỗi tạo một tệp và một nhật ký');
echo 'PASS UPLOAD '.DB::connection()->getDriverName()."\n";
