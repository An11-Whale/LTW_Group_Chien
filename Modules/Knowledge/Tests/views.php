<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

require __DIR__.'/bootstrap.php';

config(['session.driver' => 'array']);
session()->start();
Auth::guard()->setUser(new User(['email'=>'view@erp.test']));
$topics = [['id'=>12, 'name'=>'Thẻ nhân viên', 'parent_id'=>null]];
$row = ['id'=>41, 'title'=>'Cấp lại thẻ', 'topic_id'=>12, 'topic_name'=>'Thẻ nhân viên',
    'status'=>'draft', 'version_number'=>1];
$key = (string) \Illuminate\Support\Str::uuid();
$data = [
    'index'=>['articles'=>[$row], 'parents'=>$topics, 'canCreateTopic'=>true, 'canCreateArticle'=>true, 'topicKey'=>$key],
    'readerIndex'=>['articles'=>[], 'parents'=>[], 'canCreateTopic'=>false, 'canCreateArticle'=>false],
    'create'=>['topics'=>$topics, 'idempotencyKey'=>$key],
    'show'=>['article'=>$row],
];
$errors = new ViewErrorBag();
view()->share('errors', $errors);
$home = view('knowledge::index', $data['index'])->render();
verify(str_contains($home, 'Thẻ nhân viên') && str_contains($home, $data['index']['topicKey'])
    && str_contains($home, 'name="_token"'), 'K03 K15 chủ đề, khóa và CSRF');
$reader = view('knowledge::index', $data['readerIndex'])->render();
verify(!str_contains($reader, 'Soạn bài') && !str_contains($reader, 'Tạo chủ đề'), 'K10 ẩn thao tác ngoài quyền');
$empty = view('knowledge::articles.create', ['topics'=>[]] + $data['create'])->render();
verify(str_contains($empty,'<button disabled') && str_contains($empty, 'Chưa có chủ đề'), 'K03 cây rỗng');
$errors->put('default', new MessageBag(['idempotency_key'=>['Khóa sai']]));
session()->flashInput(['idempotency_key'=>'invalid']);
$form = view('knowledge::articles.create', $data['create'])->render();
verify(str_contains($form,'Khóa sai') && str_contains($form,$data['create']['idempotencyKey']), 'K06 khóa hỏng được cấp lại');
$data['show']['article']['content'] = "<b>thử</b>\n    Giữ thụt lề";
$body = view('knowledge::articles.show', $data['show'])->render();
verify(str_contains($body, e($data['show']['article']['content'])) && !str_contains($body,'<b>thử</b>'), 'K12 escape và giữ định dạng');
