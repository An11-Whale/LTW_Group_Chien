<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Services\{ArticleService, TopicService};

require __DIR__.'/http_client.php';

$author = User::whereEmail('tacgia@erp.test')->sole();
$service = app(ArticleService::class);
$topic = app(TopicService::class)->create($author, ['name'=>'Đồng thời '.uuid(),'idempotency_key'=>uuid()]);
$input = ['title'=>'Bản 1', 'topic_id'=>$topic->id, 'content'=>'Bản đầu', 'idempotency_key'=>uuid()];
$draft = $service->createDraft($author, $input);
$path = ARTICLE.'/'.$draft->id;
$clients = [new Browser($author->email), new Browser($author->email)];
$multi = curl_multi_init();
foreach ($clients as $i=>$client) {
    $client->prepare($path, ['base'=>1, 'reason'=>"Thay đổi $i", 'title'=>"Phiên $i", 'idempotency_key'=>uuid()] + $input);
    curl_multi_add_handle($multi, $client->curl);
}
do {
    $status = curl_multi_exec($multi, $active);
    if ($active) {
        curl_multi_select($multi, 1);
    }
} while ($active && $status === CURLM_OK);
$codes = [];
foreach ($clients as $client) {
    $codes[] = curl_getinfo($client->curl, CURLINFO_RESPONSE_CODE);
    curl_multi_remove_handle($multi, $client->curl);
}
sort($codes);
verify($codes === [302,409] && $draft->versions()->count() === 2, 'M23 hai phiên sửa v1, chỉ một v2 và một lỗi 409');

$before = snapshot();
$retry = ['base'=>2, 'reason'=>'Sửa sau lỗi', 'idempotency_key'=>uuid()] + $input;
$armed = true;
DB::connection()->beforeExecuting(function ($sql) use (&$armed) {
    if ($armed && str_starts_with(strtolower($sql), 'insert into') && str_contains($sql, 'knowledge_audits')) {
        $armed = false;
        throw new RuntimeException('test-audit');
    }
});
try {
    $service->revise($author, $draft->id, $retry);
    verify(false, 'M24 cần dừng khi ghi audit lỗi');
} catch (RuntimeException $e) {
    verify($e->getMessage() === 'test-audit' && snapshot() === $before
        && !DB::table('knowledge_draft_requests')->where('request_key',$retry['idempotency_key'])->exists(),
        'M24 lỗi audit khi sửa, hoàn tác cả phiên bản lẫn mã yêu cầu');
}
$service->revise($author, $draft->id, $retry);
verify($draft->versions()->count() === 3, 'M24 gửi lại thành công sau khi khắc phục');
