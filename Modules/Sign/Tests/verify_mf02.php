<?php
/**
 * Chạy trong môi trường PHP 8.3+ / Docker:
 *   docker compose --profile mysql exec -T app php Modules/Sign/Tests/verify_mf02.php
 *
 * Kiểm thử MF-02 (Phát hành lời mời và xác minh người ký):
 * Các ca #10..#16, #18, #19, #20 trong checklist kiểm thử.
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
use Modules\Sign\Models\SignInvitation;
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
        'name' => 'MF02 Creator '.$tag,
        'email' => 'mf02-creator-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $creator->givePermissionTo('access Sign');

    $signer1 = User::create([
        'name' => 'MF02 Signer 1 '.$tag,
        'email' => 'mf02-signer1-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signer1->givePermissionTo('access Sign');

    $signer2 = User::create([
        'name' => 'MF02 Signer 2 '.$tag,
        'email' => 'mf02-signer2-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $signer2->givePermissionTo('access Sign');

    $outsider = User::create([
        'name' => 'MF02 Outsider '.$tag,
        'email' => 'mf02-outsider-'.$tag.'@test.invalid',
        'password' => Str::random(30),
    ]);
    $outsider->givePermissionTo('access Sign');

    $pdfContent = "%PDF-1.4\nMF02 Contract Content\n";
    $fileData = $helper->createTempUploadedFile('mf02_contract.pdf', $pdfContent);
    $tempFiles[] = $fileData['tmp_path'];

    $createRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents', [
        'source_module' => 'Contracts',
        'source_id' => 200,
        'document_name' => 'Hop_dong_MF02.pdf',
        'document_version' => 1,
        'route_type' => 'sequential',
        'verification_method' => 'token',
        'expires_at' => '2027-01-10T17:00:00+07:00',
        'signers' => json_encode([
            ['user_id' => $signer1->id, 'role' => 'approver', 'sequence' => 1],
            ['user_id' => $signer2->id, 'role' => 'signer', 'sequence' => 2],
        ], JSON_THROW_ON_ERROR),
    ], ['file' => $fileData['file']]);

    $helper->check($createRes['status'] === 201, 'Setup: draft document created');
    $docId = (int) $createRes['body']['data']['document_id'];
    $doc = SignDocument::findOrFail($docId);
    $createdStoragePaths[] = $doc->file_path;

    // Không được phát hành lời mời trước khi publish hồ sơ
    $prePublishInvite = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$docId.'/invitations');
    $helper->check($prePublishInvite['status'] === 409, 'Pre-check: cannot issue invitations while document is draft');

    // Không có quyền publish -> 403
    $unauthPublish = $helper->apiRequest($signer1, 'POST', '/api/sign/v1/documents/'.$docId.'/publish');
    $helper->check($unauthPublish['status'] === 403, 'Auth check: signer cannot publish document');

    // Case 10 & 18a: Phát hành hồ sơ (có Idempotency-Key)
    $publishKey = (string) Str::uuid();
    $publishRes = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents/'.$docId.'/publish',
        [],
        [],
        ['Idempotency-Key' => $publishKey]
    );
    $helper->check(
        $publishRes['status'] === 200
        && ($publishRes['body']['data']['status'] ?? null) === 'pending'
        && ! empty($publishRes['body']['data']['published_at'])
        && ! empty($publishRes['body']['data']['locked_at'])
        && ($publishRes['body']['data']['signers'][0]['signing_status'] ?? null) === 'ready'
        && ($publishRes['body']['data']['signers'][1]['signing_status'] ?? null) === 'pending',
        'Case 10: publish locks document, sets pending, and opens first sequential turn'
    );

    $publishReplay = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents/'.$docId.'/publish',
        [],
        [],
        ['Idempotency-Key' => $publishKey]
    );
    $helper->check($publishReplay['status'] === 200, 'Case 18a: publish idempotency replay succeeds');

    $publishDuplicate = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$docId.'/publish');
    $helper->check($publishDuplicate['status'] === 409, 'Case 10b: re-publishing without matching idempotency key returns 409');

    // Case 11 & 18b: Phát hành lời mời, token chỉ lưu hash SHA-256
    $inviteKey = (string) Str::uuid();
    $inviteRes = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents/'.$docId.'/invitations',
        ['expires_in_hours' => 48],
        [],
        ['Idempotency-Key' => $inviteKey]
    );

    $invitations = $inviteRes['body']['data']['invitations'] ?? [];
    $helper->check(
        $inviteRes['status'] === 201 && count($invitations) === 2 && ! empty($invitations[0]['token']) && ! empty($invitations[1]['token']),
        'Case 11a: invitations issued for both signers'
    );

    $token1 = (string) $invitations[0]['token'];
    $token2 = (string) $invitations[1]['token'];
    $inv1Id = (int) $invitations[0]['invitation_id'];
    $inv2Id = (int) $invitations[1]['invitation_id'];

    $inv1Record = SignInvitation::findOrFail($inv1Id);
    $helper->check(
        hash_equals(hash('sha256', $token1), $inv1Record->token_hash)
        && $inv1Record->token_hash !== $token1,
        'Case 11b: database stores SHA-256 token_hash instead of plaintext token'
    );

    $auditWithRawToken = SignAuditLog::where('document_id', $docId)
        ->get()
        ->contains(fn ($log) => str_contains(json_encode($log->metadata ?? []), $token1));
    $helper->check(! $auditWithRawToken, 'Case 11c: plaintext token never written to audit logs');

    $inviteReplay = $helper->apiRequest(
        $creator,
        'POST',
        '/api/sign/v1/documents/'.$docId.'/invitations',
        ['expires_in_hours' => 48],
        [],
        ['Idempotency-Key' => $inviteKey]
    );
    $helper->check(
        $inviteReplay['status'] === 200
        && ($inviteReplay['body']['data']['invitations'][0]['replayed'] ?? false) === true
        && ($inviteReplay['body']['data']['invitations'][0]['token'] ?? 'not-null') === null,
        'Case 18b: invitation idempotent replay does not rotate token or leak stored secret'
    );

    // Token không tồn tại -> 422 INVALID_TOKEN
    $invalidTokenRes = $helper->apiRequest($signer1, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => str_repeat('f', 64),
    ]);
    $helper->check(
        $invalidTokenRes['status'] === 422 && ($invalidTokenRes['body']['error']['code'] ?? null) === 'INVALID_TOKEN',
        'Invalid verification token returns 422 INVALID_TOKEN'
    );

    // Case 15: Người dùng không thuộc hồ sơ / sai danh tính xác minh -> 403
    $outsiderVerify = $helper->apiRequest($outsider, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $token1,
        'document_id' => $docId,
    ]);
    $helper->check(
        $outsiderVerify['status'] === 403
        && ($outsiderVerify['body']['error']['code'] ?? null) === 'SIGNER_IDENTITY_MISMATCH'
        && $inv1Record->fresh()->failed_attempts === 1,
        'Case 15a: user outside document rejected with 403 and increments failed_attempts'
    );

    $wrongSignerVerify = $helper->apiRequest($signer2, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $token1,
    ]);
    $helper->check(
        $wrongSignerVerify['status'] === 403 && ($wrongSignerVerify['body']['error']['code'] ?? null) === 'SIGNER_IDENTITY_MISMATCH',
        'Case 15b: signer 2 using signer 1 token rejected with 403'
    );

    // Case 16: Người ký sai lượt xác minh (signer 2 thử verify trước khi signer 1 ký) -> 409 OUT_OF_TURN
    $outOfTurnVerify = $helper->apiRequest($signer2, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $token2,
    ]);
    $helper->check(
        $outOfTurnVerify['status'] === 409
        && ($outOfTurnVerify['body']['error']['code'] ?? null) === 'OUT_OF_TURN'
        && ($outOfTurnVerify['body']['error']['details']['can_sign'] ?? true) === false,
        'Case 16: out-of-turn signer rejected with 409 OUT_OF_TURN and can_sign=false'
    );

    // Case 12 & 20: Xác minh token hợp lệ cho signer 1 -> 200 contract chuẩn
    $validVerify = $helper->apiRequest($signer1, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $token1,
        'document_id' => $docId,
    ]);
    $helper->check(
        $validVerify['status'] === 200
        && ($validVerify['body']['success'] ?? false) === true
        && (int) ($validVerify['body']['data']['document_id'] ?? 0) === $docId
        && (int) ($validVerify['body']['data']['signer_id'] ?? 0) === $inv1Record->signer_id
        && ($validVerify['body']['data']['verification_status'] ?? null) === 'verified'
        && ($validVerify['body']['data']['can_sign'] ?? false) === true
        && ! empty($validVerify['body']['data']['verified_at']),
        'Case 12 & 20: valid verification returns contract response with can_sign=true'
    );

    // Case 14: Cấp lại lời mời cho signer 2 -> token2 cũ bị thu hồi -> verify token2 cũ trả 410 TOKEN_REVOKED
    $signer2RecordId = SignInvitation::findOrFail($inv2Id)->signer_id;
    $reissueRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$docId.'/invitations', [
        'signer_ids' => [$signer2RecordId],
    ]);
    $helper->check($reissueRes['status'] === 201, 'Case 14a: reissued invitation for signer 2');
    $newToken2 = (string) $reissueRes['body']['data']['invitations'][0]['token'];
    $newInv2Id = (int) $reissueRes['body']['data']['invitations'][0]['invitation_id'];

    $revokedVerify = $helper->apiRequest($signer2, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $token2,
    ]);
    $helper->check(
        $revokedVerify['status'] === 410 && ($revokedVerify['body']['error']['code'] ?? null) === 'TOKEN_REVOKED',
        'Case 14b: old revoked token rejected with 410 TOKEN_REVOKED'
    );

    // Case 13: Token hết hạn -> 410 TOKEN_EXPIRED (giả sử signer 1 đã ký xong để đến lượt signer 2)
    $doc->signers()->where('id', $inv1Record->signer_id)->update(['signing_status' => 'signed', 'signed_at' => now()]);
    SignInvitation::whereKey($newInv2Id)->update(['expires_at' => now()->subMinute()]);

    $expiredVerify = $helper->apiRequest($signer2, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $newToken2,
    ]);
    $helper->check(
        $expiredVerify['status'] === 410 && ($expiredVerify['body']['error']['code'] ?? null) === 'TOKEN_EXPIRED',
        'Case 13: expired token rejected with 410 TOKEN_EXPIRED'
    );

    // Gia hạn lại token mới cho signer 2, sau đó giả lập file trên đĩa bị sửa sau khi phát hành (Case 19)
    $freshInviteRes = $helper->apiRequest($creator, 'POST', '/api/sign/v1/documents/'.$docId.'/invitations', [
        'signer_ids' => [$signer2RecordId],
    ]);
    $freshToken2 = (string) $freshInviteRes['body']['data']['invitations'][0]['token'];

    $fullPath = app(SignFileStorageService::class)->absolutePath($doc->file_path);
    file_put_contents($fullPath, $pdfContent."\nTAMPERED_AFTER_PUBLISH");

    $tamperedVerify = $helper->apiRequest($signer2, 'POST', '/api/sign/v1/invitations/verify', [
        'token' => $freshToken2,
    ]);
    $helper->check(
        $tamperedVerify['status'] === 409
        && ($tamperedVerify['body']['error']['code'] ?? null) === 'FILE_INTEGRITY_MISMATCH'
        && SignAuditLog::where('document_id', $docId)->where('event', 'document.integrity_failed')->exists(),
        'Case 19: tampered file after publish blocks verification and logs integrity failure'
    );

    // Kiểm tra lịch sử phát hành & xác minh đầy đủ
    $helper->check(
        SignAuditLog::where('document_id', $docId)->where('event', 'document.published')->exists()
        && SignAuditLog::where('document_id', $docId)->where('event', 'invitation.issued')->exists()
        && SignAuditLog::where('document_id', $docId)->where('event', 'invitation.revoked')->exists()
        && SignAuditLog::where('document_id', $docId)->where('event', 'invitation.verified')->exists()
        && SignAuditLog::where('document_id', $docId)->where('event', 'invitation.verify_failed')->exists(),
        'Audit trail covers publish, issuance, revocation, verification, and failures'
    );

    echo PHP_EOL.'MF-02 VERIFICATION PASSED: '.$helper->assertionCount().' assertions.'.PHP_EOL;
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
