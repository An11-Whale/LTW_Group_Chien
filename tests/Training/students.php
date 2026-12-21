<?php
/** Kiểm tra account/data đã seed, không log password, không sửa bài làm của SV. */
require dirname(__DIR__,2).'/vendor/autoload.php';
$app=require dirname(__DIR__,2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Training\{StudentAccount,StudentSeeder,StudentHandoff,Record,Run};
use Illuminate\Support\Facades\{DB,Hash};
use GuzzleHttp\{Client,Cookie\CookieJar};

$checks=0;
function expectStudent(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException('FAIL: '.$label);$checks++;}
function tokenStudent(string $html):string{
 $doc=new DOMDocument;@$doc->loadHTML($html,LIBXML_NONET);
 foreach($doc->getElementsByTagName('input') as $n)if($n->getAttribute('name')==='_token')return $n->getAttribute('value');
 throw new RuntimeException('Missing CSRF token');
}
$students=StudentAccount::with('user')->orderBy('module')->orderBy('seat')->get();
expectStudent($students->count()===48,'48 student accounts');
$modules=$students->pluck('module')->unique()->values()->all();
expectStudent(count($modules)===24,'24 modules');
$before=[];$secrets=[];
foreach($students as $s){
 $u=$s->user;expectStudent($u && !$u->is_super_admin,$s->email.' not super admin');
 $permissions=$u->getAllPermissions()->pluck('name')->sort()->values()->all();
 expectStudent($permissions===['access '.$s->module],$s->email.' exactly own module');
 expectStudent($u->getRoleNames()->all()===[StudentSeeder::roleName($s->module)],$s->email.' one role');
 expectStudent($u->permissions()->count()===0,$s->email.' no direct grants');
 $secret=$s->login_secret;$secrets[]=$secret;
 expectStudent(Hash::check($secret,$u->getAuthPassword()),$s->email.' password hash matches handoff');
 expectStudent(!str_contains(DB::table('training_students')->where('id',$s->id)->value('login_secret'),$secret),$s->email.' secret encrypted at rest');
 expectStudent(!array_key_exists('login_secret',$s->toArray()),$s->email.' secret excluded from serialization');
 foreach($modules as $module)expectStudent($u->can('access '.$module)===($module===$s->module),$s->email.' permission matrix '.$module);
 foreach(['valid','attention','revision'] as $scenario){
  $record=Record::where('owner_id',$u->id)->where('module',$s->module)->where('idempotency_key',StudentSeeder::key($s->module,$s->seat,$scenario))->firstOrFail();
  expectStudent($record->revisions()->count()>=($scenario==='revision'?2:1),$s->email.' snapshots '.$scenario);
  // Chỉ kiểm tra output seed gốc trên revision gốc. Không bắt học viên giữ nguyên fixture mãi mãi.
  $key=StudentSeeder::key($s->module,$s->seat,$scenario.($scenario==='revision'?'/check/2':'/check/1'));
  $run=$record->runs()->where('idempotency_key',$key)->firstOrFail();
  expectStudent($run->status===($scenario==='attention'?'needs_attention':'passed'),$s->email.' initial check '.$scenario);
 }
 $before[$s->id]=['password_hash'=>$u->getAuthPassword(),'records'=>Record::where('owner_id',$u->id)->count(),
  'revisions'=>DB::table('training_revisions')->join('training_records','training_records.id','=','training_revisions.record_id')->where('training_records.owner_id',$u->id)->count(),
  'runs'=>Run::where('requested_by',$u->id)->count()];
}
expectStudent(count(array_unique($secrets))===48,'per-account unique passwords');
$summary=app(StudentSeeder::class)->seed(2);
expectStudent($summary['created_users']===0 && $summary['created_records']===0 && $summary['queued_checks']===0,'rerun adds no duplicate user/data/run');
foreach($students as $s){
 expectStudent($s->user->fresh()->getAuthPassword()===$before[$s->id]['password_hash'],$s->email.' password preserved on rerun');
 expectStudent(Record::where('owner_id',$s->user_id)->count()===$before[$s->id]['records'],$s->email.' records preserved');
 expectStudent(Run::where('requested_by',$s->user_id)->count()===$before[$s->id]['runs'],$s->email.' runs preserved');
}
foreach($students as $s){
 $client=new Client(['base_uri'=>'http://127.0.0.1:8000','cookies'=>new CookieJar,'http_errors'=>false,
  'allow_redirects'=>false,'timeout'=>10,'proxy'=>'']);
 $login=$client->get('/login');$token=tokenStudent((string)$login->getBody());
 $response=$client->post('/login',['form_params'=>['_token'=>$token,'email'=>$s->email,'password'=>$s->login_secret]]);
 expectStudent($response->getStatusCode()===302,$s->email.' HTTP login');
 $home=$client->get('/');$html=(string)$home->getBody();
 expectStudent($home->getStatusCode()===200 && substr_count($html,'data-module=')===1,$s->email.' sees one launcher app');
 $prefix='/modules/'.strtolower($s->module).'/examples';
 expectStudent($client->get($prefix)->getStatusCode()===200,$s->email.' own sample page');
 $next=$modules[(array_search($s->module,$modules,true)+1)%count($modules)];
 expectStudent($client->get('/modules/'.strtolower($next).'/examples')->getStatusCode()===403,$s->email.' other module forbidden');
 expectStudent($client->get('/admin/system-config')->getStatusCode()===403,$s->email.' admin page forbidden');
 $peer=StudentAccount::where('module',$s->module)->where('seat',$s->seat===1?2:1)->firstOrFail();
 $peerRecord=Record::where('owner_id',$peer->user_id)->where('module',$s->module)->firstOrFail();
 expectStudent($client->get($prefix.'/records/'.$peerRecord->id)->getStatusCode()===404,$s->email.' peer record forbidden');
 expectStudent($client->get($prefix.'/records/'.$peerRecord->id.'/revisions/1')->getStatusCode()===404,$s->email.' peer snapshot forbidden');
 $private=$client->get('/storage/training-students/student_accounts.md');
 // Laravel có thể trả 403 cho local-storage thiếu signed URL; 403/404 đều từ chối.
 expectStudent(in_array($private->getStatusCode(),[403,404],true)
  && !str_contains((string)$private->getBody(),'Tài khoản sinh viên ERP.Core'),$s->email.' handoff not public');
 $client->post('/logout',['form_params'=>['_token'=>tokenStudent((string)$client->get($prefix)->getBody())]]);
 echo 'PASS: '.$s->module.' seat '.$s->seat.' login + access isolation'.PHP_EOL;
}
// Kiểm tra seed không ghi đè một bài SV đã sửa, trong transaction rollback riêng.
DB::beginTransaction();
try{
 $s=$students->first();$r=Record::where('owner_id',$s->user_id)->firstOrFail();
 $updated=app(App\Training\Drafts::class)->update($s->user,$s->module,$r->id,$r->revision,'SV tự sửa tiêu đề',$r->payload);
 $newHash=$updated->payload_hash;
 app(StudentSeeder::class)->seed(2);
 expectStudent($updated->fresh()->title==='SV tự sửa tiêu đề' && $updated->fresh()->payload_hash===$newHash,'rerun preserves student edits');
}finally{DB::rollBack();}
// Reserved email collision không cho seeder tiếp quản một user không có provenance.
DB::beginTransaction();
try{
 $collision=User::create(['name'=>'Collision probe','email'=>StudentSeeder::email('AI',3),
  'password'=>Illuminate\Support\Str::random(24),'is_super_admin'=>true]);
 $hash=$collision->getAuthPassword();
 try{app(StudentSeeder::class)->seed(3);throw new RuntimeException('Collision accepted');}
 catch(LogicException $e){expectStudent(str_contains($e->getMessage(),'Email demo'),'unmanaged email collision rejected');}
 expectStudent($collision->fresh()->is_super_admin && $collision->fresh()->getAuthPassword()===$hash,
  'collision account unchanged');
}finally{DB::rollBack();}
// SV tự đổi mật khẩu: seed giữ password mới, bản export thử không bàn giao password cũ.
$temporary=storage_path('app/private/student-handoff-test-'.Illuminate\Support\Str::random(10));
DB::beginTransaction();
try{
 $s=$students->first();$user=$s->user->fresh();$originalSecret=$s->login_secret;
 $user->password=Illuminate\Support\Str::random(24);$user->save();$changedHash=$user->getAuthPassword();
 app(StudentSeeder::class)->seed(2);
 expectStudent($user->fresh()->getAuthPassword()===$changedHash,'student changed password preserved');
 $testHandoff=app(StudentHandoff::class)->export($temporary);
 expectStudent($testHandoff['passwords_changed_by_students']===1
  && !str_contains(file_get_contents($testHandoff['markdown']),$originalSecret),'old password omitted from handoff');
}finally{
 DB::rollBack();
 foreach(glob($temporary.'/*')?:[] as $file)unlink($file);
 if(is_dir($temporary))rmdir($temporary);
}
$handoff=app(StudentHandoff::class)->export();
expectStudent($handoff['accounts']===48 && $handoff['passwords_changed_by_students']===0,'handoff all passwords usable');
expectStudent((fileperms($handoff['markdown'])&0777)===0600 && (fileperms($handoff['csv'])&0777)===0600,'handoff file mode 0600');
echo 'PASS: '.$checks.' student-account assertions; 48 real HTTP logins; rerun preserved passwords/data; no password printed.'.PHP_EOL;
