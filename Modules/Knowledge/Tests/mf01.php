<?php
// Chỉ chạy trên DB riêng knw_test_*.
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Services\{ArticleService, TopicService};
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/http_client.php';

const ATTACHMENTS = HOME.'/attachments', PREVIEW = ARTICLE.'/preview';
$actor = User::whereEmail('tacgia@erp.test')->sole();
$writer = new Browser($actor->email);
$reader = new Browser('nguoidoc@erp.test');
$student = User::updateOrCreate(['email'=>'sv.knowledge.01@erp.test'], [
    'name'=>'SV Knowledge', 'password'=>$studentPassword = Str::random(32),
]);
$student->syncPermissions(['access Knowledge']);
$studentBrowser = new Browser($student->email, $studentPassword);
[$studentStatus, $studentPage] = $studentBrowser->get(HOME);
verify($studentStatus === 200 && !str_contains($studentPage, 'Soạn bài')
    && $studentBrowser->get(FORM)[0] === 403 && $studentBrowser->get(HOME.'/examples')[0] === 200,
    'K-CA2 sinh viên chỉ có quyền vào module, không tự nhận quyền viết');
$password = Str::random(32);
$other = User::updateOrCreate(['email'=>'e.author@erp.test'], ['name'=>'Test', 'password'=>$password]);
$other->syncPermissions(['access Knowledge','knowledge.articles.create']);
$stranger = new Browser($other->email, $password);
$service = app(ArticleService::class);
$id = substr(uuid(), 0, 8);
$topic = app(TopicService::class)->create($actor, ['name'=>'MF01 '.$id, 'idempotency_key'=>uuid()]);
$body = "## Quy trình\n\n- Một\n- Hai\n\n| A | B |\n|---|---|\n|1|2|\n\n> **Ví dụ**\n\n<script>alert(1)</script>";
$data = ['title'=>'Sổ tay '.$id,'content'=>$body,'topic_id'=>$topic->id,'idempotency_key'=>uuid()];
$before = snapshot();
[$code,$html] = $writer->json(PREVIEW, $data);
verify($code === 200 && str_contains($html, '<h2>') && str_contains($html, '<ul>')
    && str_contains($html, '<table>') && str_contains($html, '<blockquote>') && !str_contains($html, '<script>')
    && str_contains($html, 'Cần bổ sung nguồn') && $before === snapshot(), 'M01 xem trước an toàn, đủ 4 cấu trúc, thiếu nguồn, không ghi');
foreach (['[a](javascript:alert(1))','![x](https://example.org/a.jpg)', '[a](data:text/html,abc)',
    "[a][url]\n\n[url]: javaScript:bad", '[x](/modules/knowledge/articles/9999990)', '[x](//example.org)',
    '[x](https://user:pass@example.org)'] as $i=>$bad) {
    verify($writer->json(PREVIEW, ['content'=>$bad]+$data)[0] === 422
        && $writer->json(ARTICLE, ['content'=>$bad]+$data)[0] === 422, "M02 chặn link hoặc ảnh $i");
}
verify($writer->json(ARTICLE, ['references'=>'link sai']+$data)[0] === 422
    && $writer->json(ARTICLE, ['spans'=>['fake']]+$data)[0] === 422 && $before === snapshot(), 'M03 chặn URL sai và giả mạo nguồn AI');
verify($writer->post(ARTICLE, $data)[2] === LOCAL.HOME, 'M04 vẫn lưu khi thiếu nguồn');
$root = Article::whereIdempotencyKey($data['idempotency_key'])->sole();
$path = ARTICLE.'/'.$root->id;
verify($root->versions()->sole()->context['missing'] && str_contains($writer->get($path)[1], 'Cần bổ sung nguồn'), 'M04 lưu và hiển thị cờ thiếu');
[$code,$form] = $writer->get(FORM);
verify($code === 200 && str_contains($form, 'id="upload"') && str_contains($form, ATTACHMENTS), 'K-CA2 upload ngay trong Knowledge');
$bytes = "Thẻ mới\nĐến quầy hướng dẫn nhận thẻ.\n";
$file = fn ($text, $name='Noi-quy.md') => new CURLStringFile($text, $name, 'text/plain');
$upload = ['file'=>$file($bytes), 'idempotency_key'=>uuid()];
verify($writer->json(ATTACHMENTS, ['file'=>$file($bytes, 'file.exe')]+$upload, true)[0] === 422
    && $reader->json(ATTACHMENTS, $upload, true)[0] === 403, 'M05 loại tệp sai và người đọc bị chặn');
[$code,$raw] = $writer->json(ATTACHMENTS, $upload, true);
verify($code === 200, "M06 tải tệp riêng HTTP $code");
$v = json_decode($raw);
$url = ATTACHMENTS.'/versions/'.$v->id;
verify($v->revision == 1 && $writer->get($url)[1] === $bytes
    && json_decode($writer->json(ATTACHMENTS, $upload, true)[1])->id == $v->id
    && $writer->json(ATTACHMENTS, ['file'=>$file('Khác')]+$upload,true)[0] === 409, 'M06 tải đúng byte và chống lặp tệp');
verify($reader->get($url)[0] === 403 && $stranger->get($url)[0] === 404
    && !str_contains($stranger->get(FORM)[1],'Noi-quy.md'), 'M07 quyền tệp theo chủ sở hữu kể cả tác giả khác');
$refs = ['files'=>[$v->id], 'references'=>"https://example.org/guide\n".$url];
$revise = $refs + ['base'=>1, 'reason'=>'Gắn nguồn', 'idempotency_key'=>uuid()] + $data;
[$code,$html] = $writer->json($path.'/preview', $revise);
verify($code === 200 && str_contains($html, 'Đã kiểm tra quyền') && str_contains($html, 'Đúng định dạng')
    && !str_contains($html, 'Cần bổ sung nguồn'), 'M08 kiểm tra link ngoài và nội bộ, có nguồn');
verify($writer->post($path, $revise)[2] === LOCAL.$path && $writer->post($path, $revise)[0] === 302
    && $root->versions()->count() === 2 && $writer->json($path, ['title'=>'X']+$revise)[0] === 409
    && $writer->json($path, ['idempotency_key'=>uuid()]+$revise)[0] === 409,
    'M09 bổ sung v2, gửi lại, xung đột và phiên bản cũ');
verify(str_contains($writer->get($path.'?v=1')[1], 'Cần bổ sung nguồn')
    && str_contains($writer->get($path.'?v=2')[1], 'Noi-quy.md') && $writer->get($path.'?v=3')[0] === 404
    && DB::table('knowledge_audits')->where('request_key',$revise['idempotency_key'])->value('reason') === 'Gắn nguồn',
    'M10 lịch sử, lý do và audit');
$childData = ['title'=>'Con '.$id,'content'=>"[Xem bài cha]($path)\nTừ khóa $id", 'parent_id'=>$root->id, 'idempotency_key'=>uuid()]+$data;
verify($writer->post(ARTICLE,$childData)[2] === LOCAL.HOME, 'M11 tạo bài con có link về cha');
$child = Article::whereIdempotencyKey($childData['idempotency_key'])->sole();
foreach ([$root->id,$child->id] as $parent) {
    $input = ['idempotency_key'=>uuid(), 'parent_id'=>$parent, 'base'=>2]+$revise;
    verify($writer->json($path,$input)[0] === 422 && $root->refresh()->parent_id === null, 'M12 chặn vòng lặp');
}
$search = HOME.'?q='.rawurlencode('Từ khóa '.$id);
verify(str_contains($writer->get($search)[1], $childData['title'])
    && !str_contains($writer->get($search)[1], $data['title']), 'M13 tìm trong nội dung mới nhất');
foreach ([$reader, $stranger] as $viewer) {
    verify(!str_contains($viewer->get($search)[1], $childData['title'])
        && !str_contains($viewer->get(HOME.'?q='.$id)[1], $path.'"')
        && $viewer->get($path)[0] === 404 && $viewer->get($path.'?v=1')[0] === 404
        && $viewer->get($path.'/edit')[0] === 404 && in_array($viewer->json($path,$revise)[0],[403,404],true),
        'M14 KNW-AC-01 tìm, URL, lịch sử và sửa khác người');
}
verify($stranger->json(PREVIEW, ['files'=>[$v->id]]+$data)[0] === 422
    && $stranger->json(ARTICLE, ['references'=>$url]+$data)[0] === 422
    && $stranger->json(ARTICLE, ['references'=>$path]+$data)[0] === 422
    && $stranger->json(ARTICLE, ['parent_id'=>$root->id]+$data)[0] === 422,
    'M15 chặn liên kết bài, phiên bản, tệp và bài cha ngoài quyền');
$spans = [['version_id'=>$v->id,'start'=>0,'end'=>7,'sha256'=>hash('sha256','Thẻ mới')]];
$proposal = uuid();
$aiInput = ['title'=>"AI-$id",'idempotency_key'=>uuid()] + $refs + $data;
$blocked = function (callable $call) {
    try { $call(); } catch (ValidationException|HttpException $e) { return true; }
    return false;
};
verify($blocked(fn () => $service->acceptSuggestion($actor,$aiInput,$spans,$proposal,false))
    && $blocked(fn () => $service->acceptSuggestion($actor,$aiInput,[['end'=>8]+$spans[0]],$proposal,true))
    && $blocked(fn () => $service->acceptSuggestion($actor,$aiInput,[],$proposal,true)), 'M16 yêu cầu xác nhận và vị trí trích dẫn đúng');
$ai = $service->acceptSuggestion($actor,$aiInput,$spans,$proposal,true);
$aiV2 = $service->revise($actor, $ai->id,['base'=>1,'reason'=>'Biên tập','idempotency_key'=>uuid()]+$aiInput);
verify($ai->status === 'draft' && $aiV2->versions()->count() === 2
    && $aiV2->versions()->where('version_number',2)->sole()->context['spans'][0]['sha256'] === $spans[0]['sha256']
    && $reader->get(ARTICLE.'/'.$ai->id)[0] === 404, 'M17 đề nghị chỉ tạo nháp và giữ source spans');
$next = ['attachment_id'=>$v->attachment_id, 'base'=>1, 'file'=>$file('Phiên bản hai', 'moi.txt'), 'idempotency_key'=>uuid()];
[$code,$response] = $writer->json(ATTACHMENTS, $next, true);
$second = json_decode($response);
verify($code === 200 && $second->revision == 2 && $writer->get($url)[1] === $bytes
    && $writer->get(ATTACHMENTS.'/versions/'.$second->id)[1] === 'Phiên bản hai'
    && str_contains($writer->get($path)[1], 'Đã có v2')
    && $writer->json(ATTACHMENTS, ['idempotency_key'=>uuid()]+$next,true)[0] === 409, 'M18 ghim đúng phiên bản cũ khi có tệp mới');
verify($blocked(fn () => $service->acceptSuggestion($actor,['idempotency_key'=>uuid()]+$aiInput,$spans,uuid(),true)),
    'M19 phát hiện nguồn AI thay đổi trước khi áp dụng');
$module = DB::table('system_modules')->where('code','Knowledge');
$enabled = $module->value('enabled');
verify((bool) $enabled, 'M20 có cấu hình Knowledge');
$before = snapshot();
try {
    $module->update(['enabled'=>false]);
    verify($writer->get($url)[0] === 404 && $writer->get($path)[0] === 404
        && $writer->json(ATTACHMENTS,$upload,true)[0] === 404
        && $writer->json(ARTICLE, ['idempotency_key'=>uuid()]+$refs+$data)[0] === 404
        && $before === snapshot(), 'M20 tắt Knowledge chặn bài và mọi thao tác tệp');
} finally {
    $module->update(['enabled'=>$enabled]);
}
verify($writer->get($url)[1] === $bytes, 'M20 khôi phục đọc nguồn');
$revoke = ATTACHMENTS.'/'.$v->attachment_id.'/revoke';
$action = ['reason'=>'Hết hiệu lực','idempotency_key'=>uuid()];
verify($stranger->json($revoke, $action)[0] === 404 && $writer->json($revoke,$action)[0] === 204
    && $writer->json($revoke,$action)[0] === 204 && $writer->get($url)[0] === 404
    && $writer->get(ATTACHMENTS.'/versions/'.$second->id)[0] === 404, 'M21 thu hồi mọi phiên bản và gửi lặp');
$html = $writer->get($path)[1];
verify(!str_contains($html, 'Noi-quy.md') && str_contains($html,'Cần bổ sung nguồn')
    && $writer->json(PREVIEW,$refs+$data)[0] === 422 && $writer->json(ARTICLE,$refs+$data)[0] === 422
    && !str_contains($writer->get(HOME.'?q='.$id)[1], $aiInput['title']) && $writer->get(ARTICLE.'/'.$ai->id)[0] === 404,
    'M22 sau thu hồi ẩn nguồn và đề nghị AI, chặn liên kết lại');
echo "PASS MF01 ".DB::connection()->getDriverName()."\n";
