<?php
// Chạy: php Modules/Sign/Tests/verify_workflow.php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Modules\Sign\Http\Controllers\SignWorkflowController;
use Modules\Sign\Models\SignEvidence;
use Modules\Sign\Services\WorkflowService;

require __DIR__.'/../../../vendor/autoload.php';
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'QUEUE_CONNECTION' => 'sync', 'CACHE_STORE' => 'array'] as $k => $v) {
    putenv("$k=$v"); $_ENV[$k] = $_SERVER[$k] = $v;
}
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== ':memory:') exit("Dừng: không phải DB trong RAM (hãy chạy php artisan config:clear).\n");
Storage::fake('local');

// Bảng GIẢ LẬP đồng bộ schema chuẩn của TV1 & TV2, chỉ để kiểm thử hợp đồng.
Schema::create('sign_documents', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('created_by'); $t->string('status'); $t->string('route_type')->default('sequential'); $t->string('file_path'); $t->string('checksum'); $t->timestamp('expires_at')->nullable(); $t->unsignedInteger('document_version')->default(1); });
Schema::create('sign_signers', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('document_id'); $t->unsignedBigInteger('user_id')->nullable(); $t->string('signing_status')->default('pending'); });
Schema::create('sign_routes', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('document_id'); $t->unsignedBigInteger('signer_id'); $t->unsignedInteger('sequence'); $t->string('status'); });
Schema::create('sign_decisions', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('document_id'); $t->unsignedBigInteger('signer_id'); $t->string('decision'); $t->string('reason')->nullable(); $t->string('checksum'); $t->timestamp('decided_at'); });
(require __DIR__.'/../Database/Migrations/2026_12_22_030000_create_sign_workflow_tables.php')->up();

$make = function (array $orders, $expires = null) {
    Storage::disk('local')->put('sign/a.pdf', 'noi dung');
    $id = DB::table('sign_documents')->insertGetId(['created_by' => 1, 'status' => 'pending', 'route_type' => 'sequential', 'file_path' => 'sign/a.pdf', 'checksum' => hash('sha256', 'noi dung'), 'expires_at' => $expires ?? now()->addDay()]);
    $signers = [];
    foreach ($orders as $order) {
        $s = DB::table('sign_signers')->insertGetId(['document_id' => $id, 'signing_status' => 'pending']);
        DB::table('sign_routes')->insert(['document_id' => $id, 'signer_id' => $s, 'sequence' => $order, 'status' => 'waiting']);
        $signers[] = $s;
    }
    return [$id, $signers];
};
$decide = fn ($doc, $signer, $decision = 'signed') => DB::table('sign_decisions')->insert(['document_id' => $doc, 'signer_id' => $signer, 'decision' => $decision, 'reason' => $decision === 'rejected' ? 'Sai nội dung' : null, 'checksum' => hash('sha256', 'noi dung'), 'decided_at' => now()]);
$w = app(WorkflowService::class);
$statuses = fn ($s) => array_column($s['route'], 'status');
$fails = 0;
$check = function (string $name, bool $ok) use (&$fails) { echo ($ok ? 'PASS ' : 'FAIL ').$name."\n"; $fails += $ok ? 0 : 1; };
$code = function (Closure $f) { try { $f(); return 200; } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { return $e->getStatusCode(); } };

[$d, $s] = $make([1, 2, 2]);
$check('chỉ lượt 1 mở', $statuses($w->advance($d)) === ['ready', 'waiting', 'waiting']);
$check('thiếu chữ ký không complete được', $code(fn () => $w->complete($d)) === 409);
$decide($d, $s[0]);
$check('mở lượt 2 song song', $statuses($w->advance($d)) === ['signed', 'ready', 'ready']);
$decide($d, $s[1]);
$check('chờ đủ nhánh song song', $w->advance($d)['status'] === 'in_progress');
$decide($d, $s[2]);
$w->advance($d);
$check('đủ chữ ký thì job hoàn tất', $w->state($d)['status'] === 'completed');
$w->advance($d); $w->complete($d);
$check('callback lặp không nhân đôi', SignEvidence::where('document_id', $d)->count() === 1 && count($w->state($d)['history']) === 2);
$check('chứng cứ toàn vẹn', SignEvidence::where('document_id', $d)->first()->isIntact());
$check('đã hoàn tất không thu hồi được', $code(fn () => $w->revoke($d, 1, 'x')) === 409);

[$d, $s] = $make([1, 2]);
$decide($d, $s[0], 'rejected');
$r = $w->advance($d);
$check('từ chối', $r['status'] === 'rejected' && $statuses($r) === ['rejected', 'cancelled']);

[$d, $s] = $make([1], now()->subMinute());
$check('hết hạn', $w->expire($d)['status'] === 'expired');

[$d, $s] = $make([1]);
$check('chưa đến hạn không expire', $code(fn () => $w->expire($d)) === 409);
$w->revoke($d, 1, 'Đổi nội dung'); $decide($d, $s[0]);
$check('thu hồi, chữ ký đến muộn bị bỏ qua', $w->advance($d)['status'] === 'revoked');

[$d, $s] = $make([1, 2]);
$decide($d, $s[1]);
$check('ký sai lượt bị chặn', $code(fn () => $w->advance($d)) === 409);

[$d, $s] = $make([1]);
$decide($d, $s[0]); Storage::disk('local')->put('sign/a.pdf', 'bi sua');
$check('file bị sửa không complete', $code(fn () => $w->complete($d)) === 409 && $w->state($d)['status'] === 'pending');

$job = new Modules\Sign\Jobs\CompleteSignDocument($d);
$job->failed(new Symfony\Component\HttpKernel\Exception\HttpException(409, 'File gốc đã bị thay đổi (sai checksum).'));
$check('job lỗi hiện thông báo', str_contains((string) $w->state($d)['last_error'], 'sai checksum'));
$job->failed(new RuntimeException('SQLSTATE bi mat'));
$check('không lộ lỗi hệ thống', ! str_contains($w->state($d)['last_error'], 'SQLSTATE'));
Storage::disk('local')->put('sign/a.pdf', 'noi dung');
$done = $w->complete($d);
$check('thử lại thành công thì hết lỗi', $done['status'] === 'completed' && $done['last_error'] === null);

[$d, $s] = $make([1, 2]);
$decide($d, $s[1]); $decide($d, $s[0]); // lượt 2 ký trước lượt 1
$check('complete chặn chữ ký sai thứ tự', $code(fn () => $w->complete($d)) === 409);
$check('advance chặn chữ ký sai thứ tự', $code(fn () => $w->advance($d)) === 409);

[$d, $s] = $make([1]);
DB::table('sign_signers')->insert(['document_id' => $d, 'user_id' => 7]); // có trong danh sách nhưng không nằm trong tuyến
$request = Illuminate\Http\Request::create('/');
$request->setUserResolver(fn () => (object) ['id' => 7]);
$check('người ngoài tuyến không xem được', $code(fn () => app(SignWorkflowController::class)->show($request, $d)) === 404);

$routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'modules.sign.documents.'));
$check('đăng ký đủ 7 route', $routes->count() === 7);
echo $fails ? "$fails ca lỗi\n" : "Tất cả đều đạt\n";
exit($fails ? 1 : 0);
