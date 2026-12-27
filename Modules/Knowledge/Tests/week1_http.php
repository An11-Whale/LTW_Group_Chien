<?php

// Dùng DB thử riêng đã migrate --seed và tạo demo_accounts. Máy chủ web cùng DB, APP_ENV=local.
// Lệnh này tạo tài khoản và dữ liệu thử, tắt module trong chốc lát và khôi phục trong finally.
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Knowledge\Models\{Article, Topic};

require __DIR__.'/http_client.php';

function simultaneous(Browser $a, Browser $b, string $route, array $fields): void
{
    $start = snapshot();
    $multi = curl_multi_init();
    foreach ([$a,$b] as $client) {
        $client->prepare($route, $fields);
        curl_multi_add_handle($multi, $client->curl);
    }
    do {
        $status = curl_multi_exec($multi, $active);
        if ($active) {
            curl_multi_select($multi, 1);
        }
    } while ($active && $status === CURLM_OK);
    foreach ([$a,$b] as $client) {
        verify(curl_getinfo($client->curl, CURLINFO_RESPONSE_CODE) === 302, "K07 POST $route");
        curl_multi_remove_handle($multi, $client->curl);
    }
    $delta = array_map(fn ($n,$old) => $n-$old, snapshot(), $start);
    verify($delta === ($route === TOPIC ? [1,0,0,1] : [0,1,1,1]), "K07 hai phiên đồng thời $route");
}

$all = ['access Knowledge','knowledge.topics.create','knowledge.articles.create'];
$password = Str::random(32);
$make = function (string $email, array $perms, bool $admin = false) use ($password) {
    $user = User::updateOrCreate(['email'=>$email], ['name'=>'Test HTTP','password'=>$password,'is_super_admin'=>$admin]);
    $user->syncPermissions($perms);
    return new Browser($email, $password);
};
$author = User::whereEmail('tacgia@erp.test')->sole();
$a = new Browser($author->email);
$b = new Browser($author->email);
$reader = new Browser('nguoidoc@erp.test');
$other = $make('e.author@erp.test', $all);
$denied = $make('knw.noentry@erp.test', []);
$missing = $make('knw.noscope@erp.test', $all);
$admin = $make('knw.admin@erp.test', [], true);

[$code, $page] = $a->get(HOME);
verify($code === 200 && str_contains($page, 'Bản nháp của tôi') && $a->get(HOME.'/examples')[0] === 200, 'K01 hai trang chạy');
[$code, , $location] = (new Browser())->get(HOME);
verify($code === 302 && str_ends_with($location, '/login') && $denied->get(HOME)[0] === 403, 'K02 khách và người thiếu quyền');
$id = substr(uuid(),0,8);
$root = ['name'=>"Hành chính $id",'idempotency_key'=>$a->key(HOME)];
$before = snapshot();
verify($a->post(TOPIC, $root, false)[0] === 419 && snapshot() === $before, 'K15 thiếu CSRF');
verify($a->post(TOPIC, $root)[2] === LOCAL.HOME, 'K15 có CSRF');
$r = Topic::whereIdempotencyKey($root['idempotency_key'])->sole();
$child = ['name'=>"Thẻ nhân viên $id",'parent_id'=>$r->id,'idempotency_key'=>$a->key(HOME)];
verify($a->post(TOPIC, $child)[2] === LOCAL.HOME, 'K03 tạo con');
$t = Topic::whereIdempotencyKey($child['idempotency_key'])->sole();
verify($t->parent_id === $r->id && str_contains($a->get(HOME)[1], $child['name'])
    && str_contains($a->get(FORM)[1], $child['name']), 'K03 cây và form soạn');
$draft = ['title'=>"Cấp thẻ $id <b>thử</b>",'topic_id'=>$t->id,'content'=>"    Dòng đầu\n<b>thử</b>  ",'idempotency_key'=>$a->key(FORM)];
$before = snapshot();
foreach ([['title'=>''], ['status'=>'published'], ['author_id'=>5], ['created_by'=>5], ['topic_id'=>-1], ['content'=>['x']]] as $bad) {
    $url = $a->post(ARTICLE, $bad + $draft)[2];
    $html = $a->get(FORM)[1];
    verify($url === LOCAL.FORM && str_contains($html, 'role="alert"') && str_contains($html, $draft['idempotency_key'])
        && (isset($bad['content']) || str_contains($html, e($draft['content']))) && snapshot() === $before,
        'K06 lỗi và giữ form '.array_key_first($bad));
}
foreach ([[TOPIC,$child,HOME], [ARTICLE,$draft,FORM]] as [$route,$data,$page]) {
    $a->post($route, ['idempotency_key'=>'sai'] + $data);
    $html = $a->get($page)[1];
    verify(str_contains($html, 'role="alert"') && !str_contains($html, 'value="sai"') && snapshot() === $before, "K06 UUID $route");
}
$a->post(TOPIC, ['idempotency_key'=>uuid(),'author_id'=>99] + $child);
verify(str_contains($a->get(HOME)[1], 'role="alert"') && $before === snapshot(), 'K06 trường thừa tạo chủ đề');
verify($a->post(ARTICLE, $draft)[2] === LOCAL.HOME, 'K05 lưu v1');
$article = Article::whereIdempotencyKey($draft['idempotency_key'])->sole();
$version = $article->versions()->sole();
$audit = DB::table('knowledge_audits')->where('request_key',$draft['idempotency_key'])->sole();
$detail = ARTICLE.'/'.$article->id;
verify($article->status === 'draft' && $article->author_id == $author->id && $article->topic_id == $t->id
    && $version->editor_id == $author->id && $version->version_number == 1 && $version->content === $draft['content']
    && $audit->event === 'article.draft_created' && $audit->subject_id == $article->id, 'K05 đúng tác giả, v1, chủ đề và nhật ký');
$html = $a->get($detail)[1];
verify(str_contains($html, e($draft['content'])) && !str_contains($html,'<b>thử</b>')
    && str_contains($a->get(HOME)[1], e($draft['title'])), 'K12 HTML, tiếng Việt, khoảng trắng và xuống dòng');
$before = snapshot();
verify($a->post(TOPIC, $child)[2] === LOCAL.HOME && $a->post(ARTICLE, $draft)[2] === LOCAL.HOME
    && snapshot() === $before, 'K07 gửi lặp tuần tự');
verify($a->post(TOPIC,['name'=>'Khác']+$child)[0] === 409 && $a->post(ARTICLE,['title'=>'Khác']+$draft)[0] === 409
    && snapshot() === $before && $version->fresh()->title === $draft['title'] && $t->fresh()->name === $child['name'], 'K08 409 giữ nguyên bản ghi');
simultaneous($a, $b, TOPIC, ['idempotency_key'=>uuid(),'name'=>"Đồng thời $id"]+$root);
simultaneous($a, $b, ARTICLE, ['idempotency_key'=>uuid(),'title'=>"Đồng thời $id"]+$draft);
$before = snapshot();
foreach ([$reader,$other,$admin] as $viewer) {
    [$code,$listing] = $viewer->get(HOME);
    [$direct,$body] = $viewer->get($detail);
    verify($code === 200 && $direct === 404 && !str_contains($listing,"Cấp thẻ $id") && !str_contains($listing, $detail.'"')
        && !str_contains($body,'Dòng đầu') && !str_contains($body,"Cấp thẻ $id"),
        'K10 K16 không xem nháp người khác qua danh sách và URL');
}
verify($missing->get(HOME)[0] === 403 && $missing->get($detail)[0] === 403
    && $admin->post(TOPIC, $root)[0] === 403, 'K16 thiếu đơn vị và Super Admin không có quyền trực tiếp');
$newArticle = ['idempotency_key'=>$a->key(FORM)] + $draft;
$newChild = ['idempotency_key'=>$a->key(HOME)] + $child;
try {
    $r->status = 'inactive';
    $r->save();
    verify($a->post(TOPIC, $child)[0] === 404 && $a->post(TOPIC,$newChild)[0] === 404
        && !str_contains($a->get(FORM)[1], $t->name) && !str_contains($a->get(HOME)[1], $t->name), 'K04 cha ngừng, ẩn con và chặn tạo lại');
    verify($a->post(ARTICLE,$draft)[0] === 404 && $a->post(ARTICLE,$newArticle)[0] === 404
        && $a->get($detail)[0] === 404 && snapshot() === $before, 'K11 cha ngừng trong lúc đang soạn, chặn cả gửi lặp');
    $r->status = 'active';
    $r->scope_key = 'other-unit';
    $r->save();
    verify($a->post(TOPIC,$child)[0] === 404 && $a->post(ARTICLE,$newArticle)[0] === 404
        && $a->get($detail)[0] === 404, 'K11 khác đơn vị');
} finally {
    $r->status = 'active';
    $r->scope_key = 'demo';
    $r->save();
}
try {
    $author->revokePermissionTo('knowledge.articles.create');
    $author->revokePermissionTo('knowledge.topics.create');
    verify($a->post(TOPIC,$root)[0] === 403 && $a->post(TOPIC,$newChild)[0] === 403
        && $a->post(ARTICLE,$newArticle)[0] === 403 && $a->get($detail)[0] === 404
        && snapshot() === $before, 'K11 mất quyền thao tác trả 403, URL nháp trả 404');
} finally {
    $author->givePermissionTo('knowledge.articles.create', 'knowledge.topics.create');
}
$module = DB::table('system_modules')->where('code','Knowledge');
$wasEnabled = $module->value('enabled');
verify((bool) $wasEnabled, 'K13 có cấu hình Knowledge đang bật');
try {
    $module->update(['enabled'=>false]);
    verify($a->get(HOME)[0] === 404 && $a->get(HOME.'/examples')[0] === 404
        && $a->post(TOPIC,$newChild)[0] === 404 && $a->post(ARTICLE,$newArticle)[0] === 404
        && $before === snapshot(), 'K13 tắt module chặn GET, POST và mẫu');
} finally {
    $module->update(['enabled'=>$wasEnabled]);
}
verify($a->get($detail)[0] === 200, 'K13 đã khôi phục module');
echo "PASS HTTP ".DB::connection()->getDriverName()."\n";
