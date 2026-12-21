<?php
/**
 * Smoke test local: database queue + worker riêng + HTTP thật/CSRF.
 * Tạo user .invalid và dữ liệu thực hành tạm, xóa đúng các ID tạo ra trong finally.
 * Không train/download model, không gọi API bên thứ ba, không xóa job người dùng khác.
 */
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Training\{Registry, Drafts, Record, Run, CheckDraft};
use Illuminate\Support\Facades\{DB, Bus};
use Illuminate\Support\Str;
use GuzzleHttp\{Client, Cookie\CookieJar};

$count=0; $users=[]; $runIds=[];
function verifyLive(bool $ok, string $label): void {
    global $count; if(!$ok)throw new RuntimeException('FAIL: '.$label); $count++;
}
function csrf(string $html): string {
    $doc=new DOMDocument; @$doc->loadHTML($html,LIBXML_NONET);
    foreach($doc->getElementsByTagName('input') as $node)if($node->getAttribute('name')==='_token')return $node->getAttribute('value');
    throw new RuntimeException('Missing CSRF token');
}
function localClient(): Client {
    // URL hằng chỉ dùng cho test HTTP trên loopback của app, không nhận URL từ input.
    return new Client(['base_uri'=>'http://127.0.0.1:8000','cookies'=>new CookieJar,
        'http_errors'=>false,'allow_redirects'=>false,'timeout'=>10,'proxy'=>'']);
}
function loginProbe(Client $client, User $user, string $password): void {
    $page=$client->get('/login'); verifyLive($page->getStatusCode()===200,'login page');
    $res=$client->post('/login',['form_params'=>['_token'=>csrf((string)$page->getBody()),'email'=>$user->email,'password'=>$password]]);
    verifyLive($res->getStatusCode()===302,'real login');
}
try {
    $tag=Str::random(12);$password=Str::random(40);
    $owner=User::create(['name'=>'Live sample verifier','email'=>'live-'.$tag.'@test.invalid','password'=>$password]);$users[]=$owner->id;
    $other=User::create(['name'=>'Live outsider','email'=>'outside-'.$tag.'@test.invalid','password'=>$password]);$users[]=$other->id;
    $modules=array_map(fn($p)=>basename(dirname($p,2)),glob(base_path('Modules/*/Examples/Workflow.php')));sort($modules);
    foreach($modules as $module)$owner->givePermissionTo('access '.$module);
    $other->givePermissionTo('access Accounting');
    $registry=app(Registry::class);$drafts=app(Drafts::class);$original=Bus::getFacadeRoot();
    Bus::fake([CheckDraft::class]);
    DB::transaction(function()use($owner,$drafts,$registry){
        $r=$drafts->create($owner,'Accounting','After-commit probe',$registry->workflow('Accounting')->sample(),(string)Str::uuid());
        $drafts->enqueue($owner,'Accounting',$r->id,1,(string)Str::uuid());
        verifyLive(Bus::dispatched(CheckDraft::class)->isEmpty(),'no dispatch before outer transaction commits');
    });
    verifyLive(Bus::dispatched(CheckDraft::class)->count()===1,'dispatch after commit exactly once for request');
    Bus::swap($original);
    // Xóa record của probe Bus fake trước khi chạy queue thật; nó không có delivery.
    Record::where('owner_id',$owner->id)->delete();
    foreach($modules as $module){
        $record=$drafts->create($owner,$module,'Queue probe '.$module,$registry->workflow($module)->sample(),(string)Str::uuid());
        $run=$drafts->enqueue($owner,$module,$record->id,1,(string)Str::uuid());$runIds[]=$run->id;
    }
    $until=microtime(true)+40;
    do {
        $pending=Run::whereIn('id',$runIds)->whereIn('status',['queued','running'])->count();
        if(!$pending)break;
        usleep(250000);
    }while(microtime(true)<$until);
    $states=Run::whereIn('id',$runIds)->pluck('status','id')->all();
    verifyLive(count($states)===24 && count(array_filter($states,fn($s)=>$s==='passed'))===24,'24 modules pass through real database queue/worker');
    echo "PASS: 24 module jobs processed by examples-worker.\n";
    $client=localClient();loginProbe($client,$owner,$password);
    $page=$client->get('/modules/accounting/examples');verifyLive($page->getStatusCode()===200,'real examples index');
    verifyLive(str_contains($page->getHeaderLine('Content-Security-Policy'), "connect-src 'self'")
        && str_contains($page->getHeaderLine('Cache-Control'),'no-store'),'teaching security/cache headers');
    $token=csrf((string)$page->getBody());$key=(string)Str::uuid();
    $input=['title'=>'HTTP draft','payload'=>json_encode($registry->workflow('Accounting')->sample()),'idempotency_key'=>$key];
    verifyLive($client->post('/modules/accounting/examples/records',['form_params'=>$input])->getStatusCode()===419,'CSRF rejects missing token in real server');
    $input['_token']=$token;
    verifyLive($client->post('/modules/accounting/examples/records',['form_params'=>$input])->getStatusCode()===302,'real create POST');
    verifyLive($client->post('/modules/accounting/examples/records',['form_params'=>$input])->getStatusCode()===302,'replayed create POST');
    verifyLive(Record::where('owner_id',$owner->id)->where('idempotency_key',$key)->count()===1,'real HTTP creates one draft');
    $record=Record::where('owner_id',$owner->id)->where('idempotency_key',$key)->firstOrFail();
    $show=$client->get('/modules/accounting/examples/records/'.$record->id);
    verifyLive($show->getStatusCode()===200,'real show');
    verifyLive($client->get('/modules/accounting/examples/records/'.$record->id.'/revisions/1')->getStatusCode()===200,
        'real immutable revision');
    $token=csrf((string)$show->getBody());
    $stale=$client->put('/modules/accounting/examples/records/'.$record->id,['form_params'=>['_token'=>$token,
        'title'=>'Stale tab','payload'=>$input['payload'],'revision'=>999]]);
    verifyLive($stale->getStatusCode()===409,'real stale revision conflict');
    $check=$client->post('/modules/accounting/examples/records/'.$record->id.'/checks',['form_params'=>[
        '_token'=>$token,'revision'=>1,'idempotency_key'=>(string)Str::uuid()]]);
    verifyLive($check->getStatusCode()===302,'real check POST');
    $run=$record->runs()->firstOrFail();$runIds[]=$run->id;$until=microtime(true)+12;
    do { $run->refresh();if($run->status==='passed')break;usleep(250000); }while(microtime(true)<$until);
    $status=$client->get('/modules/accounting/examples/records/'.$record->id.'/checks/'.$run->id,['headers'=>['Accept'=>'application/json']]);
    $json=json_decode((string)$status->getBody(),true,512,JSON_THROW_ON_ERROR);
    verifyLive($status->getStatusCode()===200 && $json['status']==='passed' && !isset($json['run_token']),'real polling returns bounded result');
    $outsider=localClient();loginProbe($outsider,$other,$password);
    verifyLive($outsider->get('/modules/accounting/examples/records/'.$record->id)->getStatusCode()===404,'real HTTP blocks cross-owner IDOR');
    verifyLive($outsider->get('/modules/accounting/examples/records/'.$record->id.'/revisions/1')->getStatusCode()===404,
        'real HTTP blocks cross-owner historical snapshot');
    verifyLive($client->get('/assets/training/examples.css')->getStatusCode()===200,'local CSS');
    verifyLive($client->get('/assets/training/examples.js')->getStatusCode()===200,'local JS');
    echo 'PASS: '.$count.' live assertions including afterCommit, HTTP login/CSRF/idempotency/conflict/IDOR and local assets.'.PHP_EOL;
} finally {
    if(isset($original))Bus::swap($original);
    foreach($runIds as $id)DB::table('jobs')->where('queue','examples')->where('payload','like','%'.$id.'%')->delete();
    DB::table('sessions')->whereIn('user_id',$users)->delete();
    // Bulk delete bypasses Eloquent events; polymorphic role/permission pivot không
    // có FK đến users. Detach đúng hai fixture user, không dọn permission người khác.
    foreach(User::whereIn('id',$users)->get() as $user) {
        $user->syncPermissions([]); $user->syncRoles([]); $user->delete();
    }
}
