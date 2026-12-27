<?php
/**
 * Chạy trong môi trường PHP 8.3+ / Docker:
 *   docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf01.php
 *
 * Kiểm thử MF-01 (Chuẩn bị hồ sơ và cấu hình tuyến ký):
 * Các ca #1..#9, #17, #18, #20 trong checklist kiểm thử.
 * Mọi dữ liệu DB được rollback và file tạm được dọn sau khi chạy.
 */

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->instance('request', Illuminate\Http\Request::create('http://localhost'));
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
config(['cache.default' => 'array', 'permission.cache.store' => 'array', 'session.driver' => 'array']);

use App\Models\SystemModule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Sign\Models\SignAuditLog;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Services\SignFileStorageService;
use Modules\Sign\Tests\SignTestHelper;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

$helper = new SignTestHelper($kernel);
$createdStoragePaths = [];
$tempFiles = [];

DB::beginTransaction();
try {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $tag = Str::random(10);
    Permission::firstOrCreate(['name' => 'access Sign', 'guard_name' => 'web']);
    $signConfig = require base_path('Modules/Sign/Config/config.php');
    SystemModule::updateOrCreate(['code' => 'Sign'], ['label' => $signConfig['label'], 'enabled' => true]);

    $creator = User::create([
        'name' => 'Sign Creator '.$tag,
        'email' => 'sign-creator-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $creator->givePermissionTo('access Sign');

    $signer1 = User::create([
        'name' => 'Sign Signer 1 '.$tag,
        'email' => 'sign-signer1-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signer1->givePermissionTo('access Sign');

    $signer2 = User::create([
        'name' => 'Sign Signer 2 '.$tag,
        'email' => 'sign-signer2-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signer2->givePermissionTo('access Sign');

    $outsider = User::create([
        'name' => 'Sign Outsider '.$tag,
        'email' => 'sign-outsider-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $outsider->givePermissionTo('access Sign');

    $noPermUser = User::create([
        'name' => 'No Perm User '.$tag,
        'email' => 'sign-noperm-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);

    // Case 4: Tạo hồ sơ không có quyền (guest -> 401; thiếu permission access Sign -> 403)
    $guestRes = $helper->apiRequest(null, 'POST', '/api/sign/v1/documents');
    $helper->check($guestRes['status'] === 401, 'Case 4a: unauthenticated user rejected with 401');

    $noPermFile = $helper->createTempUploadedFile('noperm.pdf', "%PDF-1.4\nNoPerm\n");
    $tempFiles[] = $noPermFile['tmp_path'];
    $noPermRes = $helper->apiRequest($noPermUser, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 100,
        'document_name' => 'NoPerm.pdf',
        'signers' => [['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]],
    ], ['file' => $noPermFile['file']]);
    $helper->check($noPermRes['status'] === 403, 'Case 4b: user without access Sign permission rejected with 403');

    // Case 2: Tạo hồ sơ thiếu dữ liệu -> 422 VALIDATION_ERROR đúng contract
    $missingRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
    ]);
    $helper->check(
        $missingRes['status'] === 422
        && ($missingRes['body']['success'] ?? true) === false
        && ($missingRes['body']['error']['code'] ?? null) === 'VALIDATION_ERROR'
        && isset($missingRes['body']['error']['details']['file'])
        && isset($missingRes['body']['error']['details']['signers']),
        'Case 2 & 20: missing fields return 422 VALIDATION_ERROR contract'
    );

    // Case 3: Upload file không hợp lệ (.exe) -> 422
    $badFile = $helper->createTempUploadedFile('malware.exe', 'MZ-fake-binary', 'application/octet-stream');
    $tempFiles[] = $badFile['tmp_path'];
    $badFileRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 125,
        'document_name' => 'Hop_dong.pdf',
        'signers' => [['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]],
    ], ['file' => $badFile['file']]);
    $helper->check(
        $badFileRes['status'] === 422 && isset($badFileRes['body']['error']['details']['file']),
        'Case 3: invalid file extension rejected with 422'
    );

    // Case 7: Thêm người ký không tồn tại -> 422
    $ghostFile = $helper->createTempUploadedFile('ghost.pdf', "%PDF-1.4\nGhost\n");
    $tempFiles[] = $ghostFile['tmp_path'];
    $ghostSignerRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 125,
        'document_name' => 'Hop_dong.pdf',
        'signers' => [['user_id' => 99999999, 'role' => 'signer', 'sequence' => 1]],
    ], ['file' => $ghostFile['file']]);
    $helper->check(
        $ghostSignerRes['status'] === 422 && isset($ghostSignerRes['body']['error']['details']['signers.0.user_id']),
        'Case 7: non-existent signer user_id rejected with 422'
    );

    // Case 5b: Server không tin tưởng checksum giả từ client
    $fakeChecksumFile = $helper->createTempUploadedFile('checksum_mismatch.pdf', "%PDF-1.4\nRealContent\n");
    $tempFiles[] = $fakeChecksumFile['tmp_path'];
    $badChecksumRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 125,
        'document_name' => 'Hop_dong.pdf',
        'checksum' => str_repeat('0', 64),
        'signers' => [['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]],
    ], ['file' => $fakeChecksumFile['file']]);
    $helper->check(
        $badChecksumRes['status'] === 422 && isset($badChecksumRes['body']['error']['details']['checksum']),
        'Case 5b: server rejects forged client checksum'
    );

    // Case 1, 5a, 6, 18, 20: Tạo hồ sơ hợp lệ (multipart/form-data + vị trí ký + idempotency)
    $pdfContent = "%PDF-1.4\nHop dong lao dong test\n";
    $validFile = $helper->createTempUploadedFile('Hop_dong.pdf', $pdfContent);
    $tempFiles[] = $validFile['tmp_path'];
    $idemKey = (string) Str::uuid();

    $payload = [
        'source_module' => 'Contracts',
        'source_id' => 125,
        'document_name' => 'Hop_dong.pdf',
        'document_version' => 1,
        'route_type' => 'sequential',
        'verification_method' => 'token',
        'expires_at' => '2027-01-10T17:00:00+07:00',
        'signers' => json_encode([
            [
                'user_id' => $signer1->id,
                'role' => 'approver',
                'sequence' => 1,
                'signature_positions' => [
                    ['page' => 1, 'x' => 120, 'y' => 450, 'width' => 180, 'height' => 60, 'label' => 'Approver', 'required' => true],
                ],
            ],
            [
                'user_id' => $signer2->id,
                'role' => 'signer',
                'sequence' => 2,
            ],
        ], JSON_THROW_ON_ERROR),
    ];

    $createRes = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents',
        $payload,
        ['file' => $validFile['file']],
        ['Idempotency-Key' => $idemKey]
    );

    $helper->check(
        $createRes['status'] === 201
        && ($createRes['body']['success'] ?? false) === true
        && ($createRes['body']['data']['status'] ?? null) === 'draft'
        && ($createRes['body']['data']['document_version'] ?? null) === 1
        && ($createRes['body']['data']['checksum'] ?? null) === $validFile['sha256']
        && count($createRes['body']['data']['signers'] ?? []) === 2
        && ! array_key_exists('file_path', $createRes['body']['data'] ?? []),
        'Case 1, 5a, 6, 20: valid document created as draft with server SHA-256 and private file_path hidden'
    );

    $docId = (int) $createRes['body']['data']['document_id'];
    $createdDoc = SignDocument::findOrFail($docId);
    $createdStoragePaths[] = $createdDoc->file_path;
    $helper->check(
        is_file(app(SignFileStorageService::class)->absolutePath($createdDoc->file_path)),
        'Case 1b: uploaded file saved in private storage'
    );

    // Case 18a: Gửi request trùng Idempotency-Key với cùng nội dung -> 200, không tạo bản ghi mới
    $replayFile = $helper->createTempUploadedFile('Hop_dong.pdf', $pdfContent);
    $tempFiles[] = $replayFile['tmp_path'];
    $replayRes = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents',
        $payload,
        ['file' => $replayFile['file']],
        ['Idempotency-Key' => $idemKey]
    );
    $helper->check(
        $replayRes['status'] === 200 && (int) ($replayRes['body']['data']['document_id'] ?? 0) === $docId,
        'Case 18a: idempotent replay returns same document without duplication'
    );

    // Case 18b: Dùng lại Idempotency-Key với nội dung khác -> 409 IDEMPOTENCY_CONFLICT
    $diffFile = $helper->createTempUploadedFile('Hop_dong_khac.pdf', $pdfContent.'changed');
    $tempFiles[] = $diffFile['tmp_path'];
    $conflictRes = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents',
        [...$payload, 'document_name' => 'Hop_dong_khac.pdf'],
        ['file' => $diffFile['file']],
        ['Idempotency-Key' => $idemKey]
    );
    $helper->check(
        $conflictRes['status'] === 409 && ($conflictRes['body']['error']['code'] ?? null) === 'IDEMPOTENCY_CONFLICT',
        'Case 18b: reusing idempotency key with different payload rejected with 409'
    );

    // Case 8 & 9: Cấu hình tuyến ký tuần tự (chặn trùng sequence) và song song (cho phép trùng sequence)
    $dupSeqRes = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$docId.'/route', [
        'route_type' => 'sequential',
        'signers' => [
            ['user_id' => $signer1->id, 'role' => 'approver', 'sequence' => 1],
            ['user_id' => $signer2->id, 'role' => 'signer', 'sequence' => 1],
        ],
    ]);
    $helper->check($dupSeqRes['status'] === 422, 'Case 8a: sequential route rejects duplicate sequence');

    $seqRes = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$docId.'/route', [
        'route_type' => 'sequential',
        'verification_method' => 'token',
        'signers' => [
            ['user_id' => $signer2->id, 'role' => 'signer', 'sequence' => 1],
            ['user_id' => $signer1->id, 'role' => 'approver', 'sequence' => 2],
        ],
    ]);
    $helper->check(
        $seqRes['status'] === 200
        && ($seqRes['body']['data']['route_type'] ?? null) === 'sequential'
        && (int) ($seqRes['body']['data']['signers'][0]['user_id'] ?? 0) === $signer2->id,
        'Case 8b: sequential route updated cleanly'
    );

    $parallelRes = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$docId.'/route', [
        'route_type' => 'parallel',
        'signers' => [
            ['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1],
            ['user_id' => $signer2->id, 'role' => 'signer', 'sequence' => 1],
        ],
    ]);
    $helper->check(
        $parallelRes['status'] === 200
        && ($parallelRes['body']['data']['route_type'] ?? null) === 'parallel'
        && (int) ($parallelRes['body']['data']['route_version'] ?? 0) === 3
        && ! empty($parallelRes['body']['data']['snapshot_fingerprint'])
        && count($parallelRes['body']['data']['routes'] ?? []) === 2,
        'Case 9: parallel route configured and route_version incremented for AI staleness tracking'
    );

    // Case 17: Kiểm tra ACL danh sách và chi tiết
    $outsiderList = $helper->apiRequest($outsider, 'GET', '/api/sign/v1/documents');
    $outsiderIds = array_column($outsiderList['body']['data']['items'] ?? [], 'document_id');
    $helper->check(
        $outsiderList['status'] === 200 && ! in_array($docId, $outsiderIds, true),
        'Case 17a: document list excludes documents user cannot access'
    );

    $outsiderDetail = $helper->apiRequest($outsider, 'GET', '/api/sign/v1/documents/'.$docId);
    $helper->check(
        $outsiderDetail['status'] === 403 && ($outsiderDetail['body']['error']['code'] ?? null) === 'FORBIDDEN',
        'Case 17b: direct URL access to unauthorized document returns 403'
    );

    $signerDetail = $helper->apiRequest($signer1, 'GET', '/api/sign/v1/documents/'.$docId);
    $helper->check($signerDetail['status'] === 200, 'Case 17c: assigned signer can view document detail');

    $signerModify = $helper->apiRequest($signer1, 'PUT', '/api/sign/v1/documents/'.$docId.'/route', [
        'route_type' => 'sequential',
        'signers' => [['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]],
    ]);
    $helper->check($signerModify['status'] === 403, 'Case 17d: signer cannot modify signing route');

    // Khóa sửa tuyến khi không còn ở draft
    $createdDoc->update(['status' => SignDocument::STATUS_PENDING]);
    $lockedRouteRes = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$docId.'/route', [
        'route_type' => 'sequential',
        'signers' => [['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]],
    ]);
    $helper->check(
        $lockedRouteRes['status'] === 409 && ($lockedRouteRes['body']['error']['code'] ?? null) === 'DOCUMENT_LOCKED',
        'Case 19-prep: route modification blocked once document leaves draft'
    );

    // Tạo phiên bản mới từ hồ sơ gốc qua parent_document_id
    $v2File = $helper->createTempUploadedFile('Hop_dong_v2.pdf', "%PDF-1.4\nVersion 2\n");
    $tempFiles[] = $v2File['tmp_path'];
    $v2Res = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 125,
        'document_name' => 'Hop_dong_v2.pdf',
        'parent_document_id' => $docId,
        'signers' => json_encode([['user_id' => $signer1->id, 'role' => 'signer', 'sequence' => 1]], JSON_THROW_ON_ERROR),
    ], ['file' => $v2File['file']]);
    if (isset($v2Res['body']['data']['document_id'])) {
        $v2Doc = SignDocument::find($v2Res['body']['data']['document_id']);
        if ($v2Doc) {
            $createdStoragePaths[] = $v2Doc->file_path;
        }
    }
    $helper->check(
        $v2Res['status'] === 201 && (int) ($v2Res['body']['data']['document_version'] ?? 0) === 2,
        'Case 19b: creating replacement version increments document_version'
    );

    // Kiểm tra audit log đã ghi nhận tạo hồ sơ và cập nhật tuyến
    $helper->check(
        SignAuditLog::where('document_id', $docId)->where('event', 'document.created')->exists()
        && SignAuditLog::where('document_id', $docId)->where('event', 'route.updated')->exists(),
        'Audit logs recorded for MF-01 actions'
    );

    // Tắt module Sign -> middleware trả 404
    SystemModule::where('code', 'Sign')->update(['enabled' => false]);
    $disabledRes = $helper->apiRequest($creator, 'GET', '/api/sign/v1/documents');
    $helper->check($disabledRes['status'] === 404, 'Disabled Sign module blocks API access with 404');
    SystemModule::where('code', 'Sign')->update(['enabled' => true]);

    echo PHP_EOL.'MF-01 VERIFICATION PASSED: '.$helper->assertionCount().' assertions.'.PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $storage = app(SignFileStorageService::class);
    foreach ($createdStoragePaths as $path) {
        $storage->delete($path);
    }
    foreach ($tempFiles as $tmp) {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
    }
}
