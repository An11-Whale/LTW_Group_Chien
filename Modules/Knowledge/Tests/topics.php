<?php

/**
 * docker compose --profile mysql exec -T app php Modules/Knowledge/Tests/topics.php
 * SQLite trong RAM. --mysql, --pgsql hoặc --sqlsrv chỉ dùng với DB trống knw_test_* dùng một lần.
 * Route và các lớp thay thế A/E chỉ tồn tại trong tiến trình kiểm thử này.
 */
namespace Modules\Knowledge\Tests;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Knowledge\Http\Controllers\TopicController;
use Modules\Knowledge\Models\Topic;
use Modules\Knowledge\Policies\TopicPolicy;
use Modules\Knowledge\Services\AuditWriter;
use Modules\Knowledge\Services\KnowledgeScope;
use Modules\Knowledge\Services\TopicService;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return;
}

$scope = new class {
    public string $current = 'unit-a';

    public function key(User $user): string
    {
        return $this->current;
    }
};

$policy = new class {
    public bool $root = true;
    public bool $child = true;
    public array $hidden = ['parent' => [], 'write' => []];

    public function canCreateTopics(User $user): bool
    {
        return $this->root || $this->child;
    }

    public function create(User $user, ?Topic $parent): bool
    {
        return $parent === null ? $this->root : $this->child;
    }

    public function allowed(User $user, Builder $query, string $purpose): Builder
    {
        return $query->whereNotIn('id', $this->hidden[$purpose]);
    }
};

$audit = new class {
    public bool $fail = false;

    public function record(User $actor, string $scope, string $event, int $subjectId, string $requestKey): void
    {
        DB::table('test_events')->insert([
            'actor' => $actor->id, 'scope' => $scope, 'event' => $event,
            'subject' => $subjectId, 'request_key' => $requestKey,
        ]);
        if ($this->fail) {
            throw new RuntimeException('test audit failure');
        }
    }
};

function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL '.$label);
    }
}

function payload(string $name, ?int $parent = null): array
{
    return ['name' => $name, 'parent_id' => $parent, 'idempotency_key' => (string) Str::uuid()];
}

require dirname(__DIR__, 3).'/vendor/autoload.php';
class_alias($scope::class, KnowledgeScope::class);
class_alias($policy::class, TopicPolicy::class);
class_alias($audit::class, AuditWriter::class);
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->instance('request', Request::create('http://localhost'));
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
// Script CLI phải báo mã thoát khác 0 ngay cả khi Laravel đã đăng ký trình xử lý lỗi.
set_exception_handler(static function (\Throwable $error): never {
    fwrite(STDERR, $error::class.' tại '.basename($error->getFile()).':'.$error->getLine().' '.$error->getMessage()."\n");
    exit(1);
});

$driver = match ($argv[1] ?? null) {
    null => 'sqlite',
    '--mysql' => 'mysql',
    '--pgsql' => 'pgsql',
    '--sqlsrv' => 'sqlsrv',
    default => throw new RuntimeException('Chỉ hỗ trợ --mysql, --pgsql hoặc --sqlsrv'),
};
$connection = ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true];
if ($driver !== 'sqlite') {
    $connection = config("database.connections.$driver");
    check($connection['driver'] === $driver && empty($connection['url'])
        && preg_match('/^knw_test_[a-z0-9_]+$/D', $connection['database']),
        'Cần DB thử riêng knw_test_* và không dùng DB_URL');
}
config([
    'database.connections.topic_test' => $connection, 'cache.default' => 'array',
    'permission.cache.store' => 'array', 'session.driver' => 'array', 'app.debug' => false,
]);
DB::setDefaultConnection('topic_test');
app(PermissionRegistrar::class)->initializeCache();
// MySQL có thể trả cả bảng của các DB khác mà tài khoản được xem.
check(Schema::getTables($driver === 'mysql' ? $connection['database'] : null) === [], 'DB thử phải trống');
echo "T1-D | $driver ".DB::getServerVersion().' | PHP '.PHP_VERSION.' | Laravel '.$app->version()
    ." | scope, policy, audit và route thử riêng\n";

// K14: cài mới, gỡ ở DB thử rồi chạy lại khi đã có dữ liệu đào tạo.
(require database_path('migrations/2026_12_14_000000_create_users_table.php'))->up();
(require database_path('migrations/2026_12_14_000001_create_system_modules_table.php'))->up();
(require database_path('migrations/2026_12_14_000002_create_permission_tables.php'))->up();
$files = glob(__DIR__.'/../Database/Migrations/*_create_knowledge_topics.php');
check(count($files) === 1, 'migration chủ đề duy nhất');
$migration = require $files[0];
$migration->up();
check(Schema::hasTable('knowledge_topics'), 'K14 cài mới');
$migration->down();
check(!Schema::hasTable('knowledge_topics'), 'K14 gỡ trên DB thử');

$user = User::create(['name' => 'T1-D', 'email' => 'topics@test.invalid', 'password' => Str::random(32)]);
$permission = Permission::create(['name' => 'access Knowledge', 'guard_name' => 'web']);
$user->givePermissionTo($permission);
foreach (glob(database_path('migrations/*_training_*.php')) as $file) {
    try {
        (require $file)->up();
    } catch (QueryException $e) {
        // Trên SQL Server, migration lõi có thể dừng sau khi đã tạo xong training_records.
        // Chỉ dùng bảng đó để kiểm tra nâng cấp phần D trên DB bỏ đi.
        if ($driver !== 'sqlsrv' || !str_contains($e->getMessage(), 'multiple cascade paths')
            || !str_contains($e->getSql(), 'training_runs_requested_by_foreign')
            || !Schema::hasTable('training_records')) {
            throw $e;
        }
        echo "WARN K14 lõi SQL Server lỗi training_runs_requested_by_foreign. Chỉ thử nâng cấp bảng chủ đề với training_records.\n";
        break;
    }
}
DB::table('training_records')->insert([
    'id' => Str::uuid(), 'owner_id' => $user->id, 'module' => 'Knowledge', 'title' => 'Mẫu',
    'payload' => '{}', 'payload_hash' => hash('sha256', '{}'), 'idempotency_key' => Str::uuid(),
]);
$before = DB::table('training_records')->get()->toArray();
$migration->up();
$after = DB::table('training_records')->get()->toArray();
check(count($before) === 1 && $before == $after, 'K14 dữ liệu đào tạo');
echo "PASS K14 cài mới, gỡ, nâng cấp | training_records 1 -> 1\n";

Schema::create('test_events', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('actor');
    $t->string('scope');
    $t->string('event');
    $t->unsignedBigInteger('subject');
    $t->uuid('request_key');
});
$service = new TopicService($scope, $policy, $audit);
$app->instance(TopicService::class, $service);
Route::middleware(['web', 'module.active:Knowledge', 'auth', 'can:access Knowledge'])
    ->post('/test-only/topics', [TopicController::class, 'store']);

$post = function (array $data, int $expected, string $label, bool $web = false) use ($kernel, $user): void {
    Auth::guard('web')->setUser($user);
    $request = Request::create('http://localhost/test-only/topics', 'POST', $data, [], [], [
        'HTTP_ACCEPT' => $web ? 'text/html' : 'application/json',
    ]);
    $response = $kernel->handle($request);
    check($response->getStatusCode() === $expected, $label." cần $expected, nhận ".$response->getStatusCode());
    if ($expected === 409) {
        check(str_contains($web ? $response->getContent() : $response->getData()->message, 'tải lại trang'),
            $label.' có hướng dẫn tạo lại');
    }
    if ($expected === 302) {
        check($response->headers->get('Location') === route('modules.knowledge.index'), $label.' redirect');
        if ($web && session()->has('errors')) {
            check(session('errors')->has('parent_id') && old('name') === $data['name']
                && old('idempotency_key') === $data['idempotency_key'], $label.' giữ tên và UUID');
        } else {
            check(session('status') === 'Đã tạo chủ đề.', $label.' flash');
        }
    }
};

check($service->parents($user) === [] && $service->writable($user) === [], 'K03 cây rỗng');
$first = payload(' Hành chính ');
foreach (['id', 'created_by', 'scope_key', 'status', 'author_id', 'editor_id', 'canCreateTopic'] as $field) {
    $post($first + [$field => null], 422, 'Không nhận '.$field);
}
foreach (['', '   ', str_repeat('Đ', 121), "Thẻ\0hỏng", ['tên']] as $name) {
    $post(['name' => $name] + $first, 422, 'Tên không hợp lệ');
}
foreach ([0, -1, 'abc', true, 1.5, '1.5', [1], '9223372036854775808'] as $badId) {
    $post(['parent_id' => $badId] + $first, 422, 'Sai kiểu cha');
}
$post(['idempotency_key' => 'invalid'] + $first, 422, 'Sai UUID');
$post(payload('Hành chính', -1), 302, 'Lỗi form web', true);
check(Topic::count() === 0, 'Không ghi đầu vào sai');

DB::table('system_modules')->insert(['code' => 'Knowledge', 'label' => 'Kiến thức', 'enabled' => false]);
$post($first, 404, 'K13 module tắt');
check(Topic::count() === 0 && DB::table('test_events')->count() === 0, 'K13 không ghi khi tắt');
DB::table('system_modules')->where('code', 'Knowledge')->update(['enabled' => true]);
echo "PASS K13 POST khi tắt Knowledge trả 404, không ghi dữ liệu\n";

$post(['parent_id' => ''] + $first, 302, 'K03 gốc', true);
$root = Topic::sole();
$second = payload('Thẻ nhân viên', $root->id);
$policy->root = false;
$post($first, 403, 'K11 không còn quyền tạo gốc');
$post(['parent_id' => (string) $root->id] + $second, 302, 'K03 chỉ có quyền tạo con');
$child = $root->children()->sole();
$policy->root = true;
$rows = [
    ['id' => $root->id, 'name' => 'Hành chính', 'parent_id' => null],
    ['id' => $child->id, 'name' => 'Thẻ nhân viên', 'parent_id' => $root->id],
];
check($service->parents($user) === $rows && $service->writable($user) === $rows, 'K03 dữ liệu Blade');
check($child->parent->is($root) && $child->creator->is($user), 'K03 quan hệ');
check(DB::table('test_events')->where([
    'actor' => $user->id, 'scope' => 'unit-a', 'event' => 'topic.created',
    'subject' => $child->id, 'request_key' => $second['idempotency_key'],
])->count() === 1, 'K03 nhật ký');
echo "PASS K03 cây rỗng, Hành chính > Thẻ nhân viên, form, kiểm tra trường và nhật ký\n";

$post(['name' => 'Hành chính', 'idempotency_key' => strtoupper($first['idempotency_key'])],
    302, 'K07 cùng tên đã trim, bỏ trống cha và UUID viết hoa');
$post($second, 302, 'K07 cùng cha');
$post(['name' => 'Khác'] + $second, 409, 'K08 đổi tên');
$post(['parent_id' => null] + $second, 409, 'K08 đổi cha trên web', true);
check($child->fresh()->name === 'Thẻ nhân viên' && $child->fresh()->parent_id === $root->id, 'K08 giữ bản gốc');
check(Topic::count() === 2 && DB::table('test_events')->count() === 2, 'K07, K08 không ghi thêm');
echo "PASS K07 gửi lặp | K08 xung đột 409\n";

$third = payload('Cấp thẻ', $child->id);
$post(payload('Thiếu cha', 999999), 404, 'K04 cha không có');
$root->status = 'inactive';
$root->save();
$post($second, 404, 'K04 cha ngừng hoạt động khi gửi lại');
$post($third, 404, 'K04 tổ tiên ngừng hoạt động');
check($service->parents($user) === [], 'K04 không trả nhánh bị ngừng');
$root->status = 'active';
$root->parent_id = $child->id;
$root->save();
$post($third, 404, 'K04 chu trình');
check($service->writable($user) === [], 'K04 loại vòng khỏi danh sách');
$root->parent_id = null;
$root->save();
try {
    Topic::whereKey($root->id)->delete();
    throw new RuntimeException('K04 xóa được cha đang có con');
} catch (QueryException $e) {
    check(str_starts_with((string) $e->getCode(), '23'), 'K04 khóa ngoại');
}
echo "PASS K04 cha thiếu, ngừng, chu trình, khóa ngoại\n";

$policy->hidden['parent'] = [$child->id];
check($service->parents($user) === [$rows[0]] && $service->writable($user) === $rows, 'K11 chỉ ẩn con');
$post($second, 302, 'K11 còn quyền viết trên kết quả');
$policy->hidden['write'] = [$child->id];
$post($second, 404, 'K11 chủ đề đã tạo bị ẩn khi gửi lặp');
$post($third, 404, 'K11 cha bị ẩn');
$policy->hidden['parent'] = [];
$policy->hidden['write'] = [$root->id];
check($service->writable($user) === [] && $service->parents($user) === $rows, 'K11 tách quyền viết và tạo con');
$policy->hidden['parent'] = [$root->id];
check($service->parents($user) === [], 'K11 không lộ cha bị ẩn');
$post($third, 404, 'K11 tổ tiên ngoài quyền');
$policy->hidden['parent'] = [];
$policy->child = false;
$post($third, 403, 'K11 thu hồi trước khi gửi');
$post($second, 403, 'K11 thu hồi trước khi gửi lặp');
$policy->child = true;
$scope->current = 'unit-b';
$post($third, 404, 'K11 khác đơn vị');
check($service->parents($user) === [] && $service->writable($user) === [], 'K11 không lộ cây đơn vị khác');
$scope->current = '';
$post($first, 403, 'K11 thiếu phạm vi');
$scope->current = 'unit-a';
$user->revokePermissionTo($permission);
$post($first, 403, 'K11 mất quyền vào Knowledge');
$user->givePermissionTo($permission);
echo "PASS K11 lọc theo mục đích, thu hồi quyền 403, khác phạm vi 404\n";

$audit->fail = true;
try {
    $service->create($user, $third);
    throw new RuntimeException('Không phát hiện lỗi audit');
} catch (RuntimeException $e) {
    check($e->getMessage() === 'test audit failure', 'Lỗi audit');
}
$audit->fail = false;
check(Topic::count() === 2 && DB::table('test_events')->count() === 2, 'Không ghi trùng hoặc dở dang');
echo "PASS rollback khi ghi nhật ký lỗi | 2 chủ đề, 2 sự kiện\n";

// Cùng UUID của một người khác hoặc đơn vị khác là yêu cầu độc lập.
$other = User::create(['name' => 'T1-D2', 'email' => 'other@test.invalid', 'password' => Str::random(32)]);
$other->givePermissionTo($permission);
$otherRoot = $service->create($other, $first);
$scope->current = 'unit-b';
$anotherUnit = $service->create($user, $first);
check($otherRoot->created_by === $other->id && $anotherUnit->scope_key === 'unit-b'
    && Topic::count() === 4 && DB::table('test_events')->count() === 4, 'K07 khóa theo người và đơn vị');
$scope->current = 'unit-a';
echo "PASS K07 phân biệt người tạo và đơn vị\n";

// Một nhánh cũ có liên kết sai đơn vị phải bị loại dù chính nút con vẫn thuộc đơn vị hiện tại.
$child->parent_id = $anotherUnit->id;
$child->save();
$post($third, 404, 'K04 tổ tiên khác đơn vị');
check(!in_array($child->id, array_column($service->parents($user), 'id'), true), 'K04 ẩn nhánh sai đơn vị');
$child->parent_id = $root->id;
$child->save();
$post($third, 302, 'K03 gửi lại sau khi nhật ký hoạt động');
$leaf = $child->children()->sole();
check($leaf->name === 'Cấp thẻ' && DB::table('test_events')->where('subject', $leaf->id)->count() === 1,
    'K03 khôi phục sau rollback');
$policy->hidden['write'] = [$root->id];
check(array_column($service->writable($user), 'id') === [$otherRoot->id], 'K11 chỉ ẩn đúng nhánh ba cấp');
$policy->hidden['write'] = [];
echo "PASS K03 cây ba cấp, thử lại sau rollback | K04, K11 cô lập nhánh\n";

// Hai kết nối độc lập cùng vượt qua bước tìm khóa trước khi INSERT.
if ($driver !== 'sqlite' && function_exists('pcntl_fork')) {
    $race = payload('Đồng thời');
    $conflict = payload('Nội dung A');
    DB::disconnect();
    [$left, $right] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    $pid = pcntl_fork();
    check($pid >= 0, 'fork');
    $socket = $pid === 0 ? $left : $right;
    stream_set_timeout($socket, 10);
    Topic::creating(function () use ($socket) {
        fwrite($socket, '1');
        check(fread($socket, 1) === '1', 'K07 đồng bộ hai lần tạo');
    });
    $winner = $service->create($user, $race);
    if ($pid === 0) {
        $conflict['name'] = 'Nội dung B';
    }
    try {
        $result = $service->create($user, $conflict)->id;
    } catch (ConflictHttpException $e) {
        $result = null;
    }
    if ($pid === 0) {
        fwrite($socket, json_encode([$winner->id, $result], JSON_THROW_ON_ERROR)."\n");
        exit(0);
    }
    pcntl_waitpid($pid, $status);
    check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Tiến trình tạo đồng thời');
    [$otherId, $otherResult] = json_decode(fgets($socket), true, flags: JSON_THROW_ON_ERROR);
    check($otherId === $winner->id, 'K07 cùng ID');
    foreach ([$race, $conflict] as $input) {
        check(Topic::where('idempotency_key', $input['idempotency_key'])->count() === 1
            && DB::table('test_events')->where('request_key', $input['idempotency_key'])->count() === 1,
            'Mỗi khóa đồng thời chỉ tạo một chủ đề và một sự kiện');
    }
    echo "PASS K07 hai tiến trình $driver cùng khóa, một ID và một sự kiện\n";
    $saved = Topic::where('idempotency_key', $conflict['idempotency_key'])->sole();
    check(($result === null) !== ($otherResult === null) && $saved->id === ($result ?? $otherResult)
        && $saved->name === ($result === null ? 'Nội dung B' : 'Nội dung A'), 'K08 giữ đúng bản thắng');
    echo "PASS K08 hai tiến trình $driver cùng khóa khác tên, một lần tạo và một lỗi 409\n";
} else {
    echo "SKIP K07 đồng thời (cần DB máy chủ thử riêng và pcntl)\n";
}
