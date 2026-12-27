<?php
/**
 * Chạy trong môi trường PHP 8.3+ / Docker:
 *   docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_integration.php
 *
 * Kiểm thử tích hợp hai nghiệp vụ MF-01 + MF-02:
 * - Luồng end-to-end tuyến tuần tự (MF-01 -> MF-02 -> khóa sửa tuyến -> xác minh đúng lượt)
 * - Luồng end-to-end tuyến song song (cả 2 người ký xác minh không phụ thuộc thứ tự)
 * - Luồng tạo phiên bản thay thế sau phát hành (token bản cũ không dùng được cho bản mới)
 * - Cơ chế khóa tự động token khi thử sai vượt max_attempts
 * - Không làm hỏng workflow mẫu hiện có của Sign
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Sign\Examples\Workflow as SignExampleWorkflow;
use Modules\Sign\Exceptions\SignDomainException;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use Modules\Sign\Models\SignInvitation;
use Modules\Sign\Services\SignDocumentService;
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
        'name' => 'Int Creator '.$tag,
        'email' => 'int-creator-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $creator->givePermissionTo('access Sign');

    $signerA = User::create([
        'name' => 'Int Signer A '.$tag,
        'email' => 'int-signera-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signerA->givePermissionTo('access Sign');

    $signerB = User::create([
        'name' => 'Int Signer B '.$tag,
        'email' => 'int-signerb-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signerB->givePermissionTo('access Sign');

    $attacker = User::create([
        'name' => 'Int Attacker '.$tag,
        'email' => 'int-attacker-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $attacker->givePermissionTo('access Sign');

    // 1. Luồng tích hợp tuyến tuần tự: Tạo draft -> Cập nhật tuyến -> Phát hành -> Mời -> Xác minh theo lượt
    $seqFile = $helper->createTempUploadedFile('seq_doc.pdf', "%PDF-1.4\nSequential Contract\n");
    $tempFiles[] = $seqFile['tmp_path'];

    $seqCreate = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Sales',
        'source_id' => 501,
        'document_name' => 'Hop_dong_tuan_tu.pdf',
        'signers' => json_encode([
            ['user_id' => $signerA->id, 'role' => 'approver', 'sequence' => 1],
        ], JSON_THROW_ON_ERROR),
    ], ['file' => $seqFile['file']]);
    $helper->check($seqCreate['status'] === 201, 'Integration 1a: draft created');

    $seqDocId = (int) $seqCreate['body']['data']['document_id'];
    $createdStoragePaths[] = SignDocument::findOrFail($seqDocId)->file_path;

    $seqUpdate = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$seqDocId.'/route', [
        'route_type' => 'sequential',
        'verification_method' => 'token',
        'expires_at' => '2027-02-01T17:00:00+07:00',
        'signers' => [
            ['user_id' => $signerA->id, 'role' => 'approver', 'sequence' => 1],
            ['user_id' => $signerB->id, 'role' => 'signer', 'sequence' => 2],
        ],
    ]);
    $helper->check($seqUpdate['status'] === 200, 'Integration 1b: route updated with 2 sequential signers');

    $seqPublish = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$seqDocId.'/publish');
    $helper->check($seqPublish['status'] === 200, 'Integration 1c: document published');

    $seqLockedEdit = $helper->apiRequest($creator, 'PUT', '/api/sign/v1/documents/'.$seqDocId.'/route', [
        'route_type' => 'parallel',
        'signers' => [['user_id' => $signerA->id, 'role' => 'signer', 'sequence' => 1]],
    ]);
    $helper->check($seqLockedEdit['status'] === 409, 'Integration 1d: route locked after publish');

    $seqInvites = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$seqDocId.'/invitations');
    $helper->check($seqInvites['status'] === 201, 'Integration 1e: invitations issued');
    $tokenA = (string) $seqInvites['body']['data']['invitations'][0]['token'];
    $tokenB = (string) $seqInvites['body']['data']['invitations'][1]['token'];

    $earlyB = $helper->apiRequest($signerB, 'POST', '/api/sign/v1/invitations/verify', ['token' => $tokenB]);
    $helper->check($earlyB['status'] === 409, 'Integration 1f: signer B blocked before signer A completes');

    $verifyA = $helper->apiRequest($signerA, 'POST', '/api/sign/v1/invitations/verify', ['token' => $tokenA]);
    $helper->check(
        $verifyA['status'] === 200 && ($verifyA['body']['data']['can_sign'] ?? false) === true,
        'Integration 1g: signer A verified in turn'
    );

    // Mô phỏng kết quả ký của signer A (phạm vi Thành viên 2) để kiểm tra lượt tiếp theo mở cho signer B
    Signer::where('document_id', $seqDocId)->where('user_id', $signerA->id)->update([
        'signing_status' => Signer::STATUS_SIGNED,
        'signed_at' => now(),
    ]);

    $verifyB = $helper->apiRequest($signerB, 'POST', '/api/sign/v1/invitations/verify', ['token' => $tokenB]);
    $helper->check(
        $verifyB['status'] === 200 && ($verifyB['body']['data']['can_sign'] ?? false) === true,
        'Integration 1h: signer B verified after signer A signed'
    );

    // 2. Luồng tích hợp tuyến song song: signer B có thể xác minh trước signer A
    $parFile = $helper->createTempUploadedFile('par_doc.pdf', "%PDF-1.4\nParallel Contract\n");
    $tempFiles[] = $parFile['tmp_path'];

    $parCreate = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Purchase',
        'source_id' => 601,
        'document_name' => 'Hop_dong_song_song.pdf',
        'route_type' => 'parallel',
        'signers' => json_encode([
            ['user_id' => $signerA->id, 'role' => 'signer', 'sequence' => 1],
            ['user_id' => $signerB->id, 'role' => 'signer', 'sequence' => 1],
        ], JSON_THROW_ON_ERROR),
    ], ['file' => $parFile['file']]);
    $parDocId = (int) $parCreate['body']['data']['document_id'];
    $createdStoragePaths[] = SignDocument::findOrFail($parDocId)->file_path;

    $parPublish = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$parDocId.'/publish');
    $helper->check(
        $parPublish['status'] === 200
        && ($parPublish['body']['data']['signers'][0]['signing_status'] ?? null) === 'ready'
        && ($parPublish['body']['data']['signers'][1]['signing_status'] ?? null) === 'ready',
        'Integration 2a: parallel publish activates all signers'
    );

    $parInvites = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$parDocId.'/invitations');
    $parTokenA = (string) $parInvites['body']['data']['invitations'][0]['token'];
    $parTokenB = (string) $parInvites['body']['data']['invitations'][1]['token'];

    $parVerifyB = $helper->apiRequest($signerB, 'POST', '/api/sign/v1/invitations/verify', ['token' => $parTokenB]);
    $parVerifyA = $helper->apiRequest($signerA, 'POST', '/api/sign/v1/invitations/verify', ['token' => $parTokenA]);
    $helper->check(
        $parVerifyB['status'] === 200 && $parVerifyA['status'] === 200,
        'Integration 2b: parallel signers verify in any order'
    );

    // 3. Tạo phiên bản mới từ hồ sơ đã phát hành -> token hồ sơ cũ không áp sang phiên bản mới
    $v2File = $helper->createTempUploadedFile('seq_doc_v2.pdf', "%PDF-1.4\nSequential Contract V2\n");
    $tempFiles[] = $v2File['tmp_path'];

    $v2Create = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Sales',
        'source_id' => 501,
        'document_name' => 'Hop_dong_tuan_tu_v2.pdf',
        'parent_document_id' => $seqDocId,
        'signers' => json_encode([
            ['user_id' => $signerA->id, 'role' => 'approver', 'sequence' => 1],
        ], JSON_THROW_ON_ERROR),
    ], ['file' => $v2File['file']]);
    $v2DocId = (int) $v2Create['body']['data']['document_id'];
    $createdStoragePaths[] = SignDocument::findOrFail($v2DocId)->file_path;

    $crossVersionVerify = $helper->apiRequest($signerA, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $tokenA,
        'document_id' => $v2DocId,
    ]);
    $helper->check(
        $crossVersionVerify['status'] === 403 && ($crossVersionVerify['body']['error']['code'] ?? null) === 'SIGNER_IDENTITY_MISMATCH',
        'Integration 3: token from v1 rejected against replacement document v2'
    );

    // 4. Tự động thu hồi token khi thử sai quá max_attempts
    $lockInvRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$parDocId.'/invitations', [
        'signer_ids' => [Signer::where('document_id', $parDocId)->where('user_id', $signerA->id)->value('id')],
    ]);
    $targetToken = (string) $lockInvRes['body']['data']['invitations'][0]['token'];
    $targetInvId = (int) $lockInvRes['body']['data']['invitations'][0]['invitation_id'];
    $maxAttempts = (int) config('sign_options.max_verify_attempts', 5);

    for ($i = 0; $i < $maxAttempts; $i++) {
        $bruteRes = $helper->apiRequest($attacker, 'POST', '/api/sign/v1/invitations/verify', ['token' => $targetToken]);
        $helper->check($bruteRes['status'] === 403, 'Integration 4a: attacker attempt '.($i + 1).' rejected with 403');
    }

    $revokedInv = SignInvitation::findOrFail($targetInvId);
    $helper->check(
        $revokedInv->revoked_at !== null && $revokedInv->revoked_reason === 'max_attempts_exceeded',
        'Integration 4b: token auto-revoked after exceeding max failed attempts'
    );

    $realAfterLock = $helper->apiRequest($signerA, 'POST', '/api/sign/v1/invitations/verify', ['token' => $targetToken]);
    $helper->check(
        $realAfterLock['status'] === 410 && ($realAfterLock['body']['error']['code'] ?? null) === 'TOKEN_REVOKED',
        'Integration 4c: auto-revoked token can no longer be verified even by legitimate signer'
    );

    // 5. Kiểm tra guard snapshot & ACL cho AI-01 / AI-02 (SYS-02, SYS-03)
    $seqDocModel = SignDocument::findOrFail($seqDocId);
    $docService = app(SignDocumentService::class);
    $checkedDoc = $docService->assertSnapshotValid(
        $signerA,
        $seqDocModel->id,
        $seqDocModel->document_version,
        $seqDocModel->checksum,
        $seqDocModel->route_version,
    );
    $helper->check($checkedDoc->id === $seqDocId, 'Integration 5a: valid snapshot passes assertSnapshotValid');

    $staleCaught = false;
    try {
        $docService->assertSnapshotValid(
            $signerA,
            $seqDocModel->id,
            $seqDocModel->document_version,
            $seqDocModel->checksum,
            $seqDocModel->route_version - 1,
        );
    } catch (SignDomainException $e) {
        $staleCaught = $e->errorCode() === 'STALE_PREDICTION' && $e->statusCode() === 409;
    }
    $helper->check($staleCaught, 'Integration 5b: changed route_version triggers 409 STALE_PREDICTION');

    $helper->check(
        Gate::forUser($signerB)->allows('requestAiAnalysis', $seqDocModel)
        && ! Gate::forUser($signerB)->allows('reviewAiProposal', $seqDocModel)
        && Gate::forUser($signerA)->allows('reviewAiProposal', $seqDocModel)
        && ! Gate::forUser($attacker)->allows('requestAiAnalysis', $seqDocModel),
        'Integration 5c: SignDocumentPolicy separates AI view/request and review/accept roles'
    );

    // 6. Không làm hỏng workflow mẫu hiện có của Sign
    $exampleWorkflow = app(SignExampleWorkflow::class);
    $sampleValid = $exampleWorkflow->validate($exampleWorkflow->sample());
    $helper->check($exampleWorkflow->evaluate($sampleValid)['issues'] === [], 'Integration 6: existing Sign example workflow unaffected');

    echo PHP_EOL.'INTEGRATION VERIFICATION PASSED: '.$helper->assertionCount().' assertions.'.PHP_EOL;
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
