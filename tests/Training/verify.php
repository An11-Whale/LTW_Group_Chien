<?php
/**
 * Chạy: docker compose --profile mysql exec -T app php tests/Training/verify.php
 * Kiểm tra business samples + ranh giới kỹ thuật, không đánh giá model AI.
 * Fixture DB được rollback; HTTP ngoài bị chặn; queue không chạy fixture sau rollback.
 */
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('http://localhost'));
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
config(['cache.default'=>'array', 'permission.cache.store'=>'array', 'session.driver'=>'array']);

use App\Models\{User, SystemModule};
use App\Training\{Registry, Drafts, Record, Run, CheckDraft, Audit, FixedPoint, DependencyGraph};
use Illuminate\Support\Facades\{DB, Http, Auth, Bus};
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

$checks = 0;
function check(bool $test, string $message): void {
    global $checks;
    if (!$test) throw new RuntimeException('FAIL: '.$message);
    $checks++;
}
function httpError(callable $fn, int $status, string $label): void {
    try { $fn(); } catch (HttpException $e) { check($e->getStatusCode()===$status,$label); return; }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) { check($status===404,$label); return; }
    throw new RuntimeException('FAIL: '.$label.' did not reject');
}
function invalid(callable $fn, string $label): void {
    try { $fn(); } catch (Illuminate\Validation\ValidationException $e) { check(true,$label); return; }
    throw new RuntimeException('FAIL: '.$label.' accepted invalid schema');
}
function canonicalData(mixed $value): mixed {
    // MySQL JSON có thể sắp lại object keys; key order không đổi nghĩa,
    // nhưng list order và scalar types vẫn phải được giữ để kiểm tra snapshot.
    if (!is_array($value)) return $value;
    if (!array_is_list($value)) ksort($value);
    return array_map('canonicalData', $value);
}
function requestAs(?User $user, string $uri, string $method='GET', array $data=[]): Symfony\Component\HttpFoundation\Response {
    global $kernel;
    Auth::forgetGuards();
    if ($user) Auth::guard('web')->setUser($user);
    $req = Illuminate\Http\Request::create('http://localhost'.$uri,$method,$data,[],[],['HTTP_ACCEPT'=>'text/html']);
    $req->setUserResolver(fn()=>$user);
    return $kernel->handle($req);
}

Http::preventStrayRequests();
DB::beginTransaction();
try {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $tag = Str::random(12);
    $owner = User::create(['name'=>'Sample verifier','email'=>'samples-'.$tag.'@test.invalid','password'=>Str::random(30)]);
    $other = User::create(['name'=>'Other sample owner','email'=>'other-'.$tag.'@test.invalid','password'=>Str::random(30)]);
    $registry = app(Registry::class); $drafts = app(Drafts::class);
    $modules = array_map(fn($p)=>basename(dirname($p,2)),glob(base_path('Modules/*/Examples/Workflow.php')));
    sort($modules); check(count($modules)===24,'24 domain examples discovered');
    foreach ($modules as $module) {
        Permission::firstOrCreate(['name'=>'access '.$module,'guard_name'=>'web']);
        $metadata=require base_path('Modules/'.$module.'/Config/config.php');
        SystemModule::updateOrCreate(['code'=>$module], ['label'=>$metadata['label'],'enabled'=>true]);
        $owner->givePermissionTo('access '.$module);
    }
    $owner = $owner->fresh();
    foreach ($modules as $module) {
        $workflow = $registry->workflow($module);
        $fixtures = json_decode(file_get_contents(base_path('Modules/'.$module.'/Examples/fixtures.json')),true,512,JSON_THROW_ON_ERROR);
        $valid = $workflow->validate($fixtures['valid']);
        check($workflow->sample()===$valid,$module.': sample agrees with validator/fixture');
        $result = $workflow->evaluate($valid);
        check($result['issues']===[],$module.': valid domain sample passes');
        $bad = $workflow->validate($fixtures['needs_attention']);
        check(count($workflow->evaluate($bad)['issues'])>0,$module.': domain boundary detected');
        invalid(fn()=>$workflow->validate([...$valid,'owner_id'=>$other->id]),$module.': forged root key rejected');
        $key=(string)Str::uuid();
        $record=$drafts->create($owner,$module,'Mẫu '.$module,$valid,$key);
        check($record->revision===1,$module.': initial revision');
        $again=$drafts->create($owner,$module,'Mẫu '.$module,$valid,$key);
        check($again->id===$record->id && $record->audits()->count()===1,$module.': create idempotency');
        httpError(fn()=>$drafts->create($owner,$module,'Nội dung khác',$valid,$key),409,$module.': key reuse conflict');
        $runKey=(string)Str::uuid();
        $run=$drafts->enqueue($owner,$module,$record->id,1,$runKey);
        $replay=$drafts->enqueue($owner,$module,$record->id,1,$runKey);
        check($run->id===$replay->id && $record->runs()->count()===1,$module.': run idempotency');
        app()->call([new CheckDraft($run->id),'handle']);
        check($run->fresh()->status==='passed',$module.': queued validator completes');
        $count=$record->audits()->count();
        app()->call([new CheckDraft($run->id),'handle']);
        check($record->audits()->count()===$count,$module.': duplicate job has no second effect');
        $old=$drafts->enqueue($owner,$module,$record->id,1,(string)Str::uuid());
        $updated=$drafts->update($owner,$module,$record->id,1,'Mẫu '.$module,$bad);
        check($updated->revision===2,$module.': revision increments');
        check($record->revisions()->count()===2
            && canonicalData($record->revisions()->where('revision',1)->firstOrFail()->payload)===canonicalData($valid),
            $module.': immutable historical input retained');
        check($drafts->create($owner,$module,'Mẫu '.$module,$valid,$key)->id===$record->id,
            $module.': original create replay survives later edits');
        httpError(fn()=>$drafts->create($owner,$module,'Mẫu '.$module,$bad,$key),409,
            $module.': creation signature does not follow mutable payload');
        app()->call([new CheckDraft($old->id),'handle']);
        check($old->fresh()->status==='expired',$module.': stale job cannot publish');
        httpError(fn()=>$drafts->update($owner,$module,$record->id,1,'Tab cũ',$valid),409,$module.': optimistic conflict');
        $new=$drafts->enqueue($owner,$module,$record->id,2,(string)Str::uuid());
        app()->call([new CheckDraft($new->id),'handle']);
        check($new->fresh()->status==='needs_attention',$module.': invalid domain snapshot stays attention');
        $slug=strtolower($module);
        check(requestAs($owner,'/modules/'.$slug.'/examples')->getStatusCode()===200,$module.': protected index renders');
        $response=requestAs($owner,'/modules/'.$slug.'/examples/records/'.$record->id);
        check($response->getStatusCode()===200 && str_contains($response->getContent(),'revision'),$module.': show renders');
        check(requestAs($owner,'/modules/'.$slug.'/examples/records/'.$record->id.'/revisions/1')->getStatusCode()===200,
            $module.': historical revision renders with owner ACL');
        $status=requestAs($owner,'/modules/'.$slug.'/examples/records/'.$record->id.'/checks/'.$new->id);
        check($status->getStatusCode()===200 && !str_contains($status->getContent(),'run_token'),$module.': status response allowlist');
        check(requestAs($other,'/modules/'.$slug.'/examples')->getStatusCode()===403,$module.': module permission enforced');
        check(requestAs(null,'/modules/'.$slug.'/examples')->getStatusCode()===302,$module.': guest redirected');
        echo 'PASS: '.$module.' domain + version/queue/ACL/routes'.PHP_EOL;
    }
    $other->givePermissionTo('access Accounting'); $other=$other->fresh();
    check(Illuminate\Support\Facades\Artisan::call('examples:grant',
        ['email'=>$other->email,'module'=>'Sales'])===0,'targeted CLI permission grant');
    check($other->fresh()->can('access Sales') && !$other->fresh()->is_super_admin,'grant is not super-admin promotion');
    $account = Record::where('owner_id',$owner->id)->where('module','Accounting')->firstOrFail();
    httpError(fn()=>$drafts->owned($other,'Accounting',$account->id),404,'cross-owner IDOR');
    httpError(fn()=>$drafts->update($other,'Accounting',$account->id,1,'Unauthorized',[]),404,
        'service authorizes owner before payload validation');
    $admin=User::create(['name'=>'Training admin verifier','email'=>'admin-'.$tag.'@test.invalid',
        'password'=>Str::random(30),'is_super_admin'=>true]);
    httpError(fn()=>$drafts->owned($admin,'Accounting',$account->id),404,'super-admin does not bypass sandbox row ACL');
    httpError(fn()=>$drafts->owned($owner,'Sales',$account->id),404,'cross-module IDOR');
    httpError(fn()=>$drafts->owned($owner,'Accounting','not-a-uuid'),404,'invalid UUID rejected before DB cast');
    check(requestAs($owner,'/modules/accounting/examples/records/'.$account->id.'/checks/not-a-uuid')->getStatusCode()===404,
        'run route UUID constraint');
    check(requestAs($other,'/modules/accounting/examples/records/'.$account->id)->getStatusCode()===404,'HTTP cross-owner show rejected');
    check(requestAs($owner,'/modules/accounting/examples/records/'.$account->id.'/revisions/999999999999999')->getStatusCode()===404,
        'historical revision bounded before SQL cast');
    $immutable=$account->revisions()->where('revision',1)->firstOrFail();
    try { $immutable->update(['title'=>'Forbidden mutation']); throw new RuntimeException('Snapshot mutated'); }
    catch (LogicException $e) { check(true,'snapshot mutation rejected'); }
    $sample=$registry->workflow('Accounting')->sample();
    $blocked=$drafts->enqueue($owner,'Accounting',$account->id,$account->revision,(string)Str::uuid());
    $owner->revokePermissionTo('access Accounting');
    app()->call([new CheckDraft($blocked->id),'handle']);
    check($blocked->fresh()->status==='expired','permission revoked before worker');
    $owner->givePermissionTo('access Accounting');
    // Đổi quyền NGAY TRONG lúc tính: kiểm tra đầu job là chưa đủ.
    // Test double chỉ ở đây, không thêm nhánh giả lập vào code production.
    $real=$registry->workflow('Accounting');
    $double=new class($real, $owner->id) extends App\Training\Workflow {
        public function __construct(private App\Training\Workflow $real, private int $actor) {}
        public function title(): string { return $this->real->title(); }
        public function requirement(): string { return $this->real->requirement(); }
        public function rules(): array { return $this->real->rules(); }
        public function sample(): array { return $this->real->sample(); }
        public function evaluate(array $data): array {
            User::findOrFail($this->actor)->revokePermissionTo('access Accounting');
            return $this->real->evaluate($data);
        }
    };
    app()->instance(Modules\Accounting\Examples\Workflow::class,$double);
    try {
        $during=$drafts->enqueue($owner,'Accounting',$account->id,$account->revision,(string)Str::uuid());
        app()->call([new CheckDraft($during->id),'handle']);
        check($during->fresh()->status==='expired' && $during->fresh()->result===null,'permission revoked during evaluation');
    } finally {
        app()->forgetInstance(Modules\Accounting\Examples\Workflow::class);
        // Test double đổi quyền qua User instance khác: bỏ relation cache trước restore.
        $owner->refresh()->givePermissionTo('access Accounting');
    }
    $off=$drafts->enqueue($owner,'Accounting',$account->id,$account->revision,(string)Str::uuid());
    SystemModule::where('code','Accounting')->update(['enabled'=>false]);
    check(requestAs($owner,'/modules/accounting/examples')->getStatusCode()===404,'disabled module route');
    app()->call([new CheckDraft($off->id),'handle']);
    check($off->fresh()->status==='expired','disabled module job');
    SystemModule::where('code','Accounting')->update(['enabled'=>true]);
    // Same-origin escaped HTML. Chỉ assert raw payload không thực thi; không gọi browser/external API.
    $xss=$drafts->create($owner,'Discuss','<script>alert(1)</script>',
        ['message'=>'</textarea><script>alert(1)</script>','members'=>['alice']],(string)Str::uuid());
    $html=requestAs($owner,'/modules/discuss/examples/records/'.$xss->id)->getContent();
    check(!str_contains($html,'<script>alert(1)</script>') && str_contains($html,'&lt;script&gt;'),'stored text escaped');
    check(!str_contains($html,'https://cdn.'),'teaching page has no remote CDN');
    check(FixedPoint::minor('0.10')+FixedPoint::minor('0.20')===30,'exact decimal arithmetic');
    check(FixedPoint::basisPoints(1,5000)===1,'half-up boundary');
    check(FixedPoint::display(-1)==='-0.01','negative result display');
    check(count(DependencyGraph::inspect(['A'],[['A','MISSING']])['issues'])===1,'unknown dependency');
    invalid(fn()=>$registry->workflow('Sales')->validate(['valid_from'=>'2026-12-15','valid_until'=>'2026-12-31',
        'lines'=>[['quantity'=>1,'unit_price'=>'1.00','discount_bps'=>0,'owner_id'=>1]]]),'nested key injection');
    $base=$drafts->create($owner,'Accounting','Recovery probe',$sample,(string)Str::uuid());
    $hung=$drafts->enqueue($owner,'Accounting',$base->id,1,(string)Str::uuid());
    Run::whereKey($hung->id)->update(['status'=>'running','updated_at'=>now()->subMinutes(4)]);
    Illuminate\Support\Facades\Artisan::call('examples:recover');
    check($hung->fresh()->status==='failed','stale lease recovery');
    check(requestAs($owner,'/modules/accounting/examples/guide/technical')->getStatusCode()===200,'static guide allowlist');
    check(requestAs($owner,'/modules/accounting/examples/guide/secret')->getStatusCode()===404,'no arbitrary guide path');
    // Image production cài --no-dev, không giả định có PHPUnit chỉ để assert.
    check(Http::recorded()->isEmpty(), 'no external HTTP');
    check(requestAs($owner,'/modules/ai')->getStatusCode()===200,'existing AI index still renders');
    echo 'PASS: '.$checks.' assertions; no external HTTP; test data rolled back.'.PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}
