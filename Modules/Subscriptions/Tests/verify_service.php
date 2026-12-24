<?php

$projectRoot = dirname(__DIR__, 3);

require $projectRoot . '/vendor/autoload.php';

$app = require $projectRoot . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Use an isolated in-memory SQLite database.
config([
    'database.default' => 'approval_test',
    'database.connections.approval_test' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ],
]);

\DB::purge('approval_test');
\DB::setDefaultConnection('approval_test');

$db = \DB::connection('approval_test');
$schema = \Schema::connection('approval_test');

// Minimal users table for actor_id foreign key.
$schema->create('users', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->string('name');
});

// Test fixture for Member 2's Version table.
// This is temporary and does not modify Member 2's code.
$schema->create('sub_plan_versions', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->unsignedBigInteger('plan_id');
    $table->string('status', 30);
    $table->unsignedBigInteger('approved_by')->nullable();
    $table->timestamp('approved_at')->nullable();
});

// Run the actual Approval migration on isolated SQLite.
$migrationPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_24_193141_create_sub_plan_approvals_table.php';

$migration = require $migrationPath;

$migration->up();

$actorId = (int) $db->table('users')->insertGetId([
    'name' => 'Approval Test User',
]);

$service = new \Modules\Subscriptions\Services\ApprovalService(
    new \Modules\Subscriptions\Services\ApprovalStateMachine()
);

$passed = 0;
$failed = 0;

$assert = static function (
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new \RuntimeException($message);
    }
};

$run = static function (
    string $name,
    callable $test
) use (&$passed, &$failed): void {
    try {
        $test();
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $exception) {
        echo "[FAIL] {$name}: {$exception->getMessage()}\n";
        $failed++;
    }
};

$expectHttpStatus = static function (
    callable $callback,
    int $expectedStatus
): void {
    try {
        $callback();
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
        if ($exception->getStatusCode() !== $expectedStatus) {
            throw new \RuntimeException(
                'Expected HTTP ' . $expectedStatus .
                ', received ' . $exception->getStatusCode()
            );
        }

        return;
    }

    throw new \RuntimeException(
        "Expected HTTP {$expectedStatus}, but no HTTP exception was thrown."
    );
};

echo "=== APPROVAL SERVICE TEST ===\n\n";

// 1. Submit
$submitVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => 101,
    'status' => 'draft',
]);

$submitApprovalId = null;

$run('Submit changes draft to pending_approval', function () use (
    $service,
    $db,
    $actorId,
    $submitVersionId,
    $assert,
    &$submitApprovalId
): void {
    $approval = $service->submit(
        101,
        $submitVersionId,
        $actorId,
        'test-submit-001'
    );

    $submitApprovalId = (int) $approval->id;

    $assert(
        $db->table('sub_plan_versions')
            ->where('id', $submitVersionId)
            ->value('status') === 'pending_approval',
        'Version status was not updated.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('id', $submitApprovalId)
            ->exists(),
        'Approval history was not created.'
    );
});

// 2. Repeat the same request
$run('Same idempotency key does not create duplicate history', function () use (
    $service,
    $db,
    $actorId,
    $submitVersionId,
    $assert,
    $submitApprovalId
): void {
    $approval = $service->submit(
        101,
        $submitVersionId,
        $actorId,
        'test-submit-001'
    );

    $assert(
        (int) $approval->id === $submitApprovalId,
        'The existing Approval record was not returned.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('idempotency_key', 'test-submit-001')
            ->count() === 1,
        'Duplicate Approval history was created.'
    );
});

// 3. Reuse key with a different action
$run('Reusing key for a different action returns 409', function () use (
    $service,
    $actorId,
    $submitVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->approve(
            101,
            $submitVersionId,
            $actorId,
            'test-submit-001'
        ),
        409
    );
});

// 4. Approve
$run('Approve updates status and approval metadata', function () use (
    $service,
    $db,
    $actorId,
    $submitVersionId,
    $assert
): void {
    $approval = $service->approve(
        101,
        $submitVersionId,
        $actorId,
        'test-approve-001'
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $submitVersionId)
        ->first();

    $assert(
        $version->status === 'approved',
        'Version status is not approved.'
    );

    $assert(
        (int) $version->approved_by === $actorId,
        'approved_by is incorrect.'
    );

    $assert(
        $version->approved_at !== null,
        'approved_at was not recorded.'
    );

    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Approve,
        'Approval action Enum is incorrect.'
    );
});

// 5. Reject
$rejectVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => 102,
    'status' => 'pending_approval',
]);

$run('Reject changes status and saves reason', function () use (
    $service,
    $db,
    $actorId,
    $rejectVersionId,
    $assert
): void {
    $approval = $service->reject(
        102,
        $rejectVersionId,
        $actorId,
        'test-reject-001',
        'Thiếu thông tin điều kiện thu phí.'
    );

    $assert(
        $db->table('sub_plan_versions')
            ->where('id', $rejectVersionId)
            ->value('status') === 'rejected',
        'Version status is not rejected.'
    );

    $assert(
        $approval->reason === 'Thiếu thông tin điều kiện thu phí.',
        'Reject reason was not saved.'
    );
});

// 6. Retire
$retireVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => 103,
    'status' => 'published',
]);

$run('Retire changes published to retired', function () use (
    $service,
    $db,
    $actorId,
    $retireVersionId,
    $assert
): void {
    $service->retire(
        103,
        $retireVersionId,
        $actorId,
        'test-retire-001',
        'Test retirement.'
    );

    $assert(
        $db->table('sub_plan_versions')
            ->where('id', $retireVersionId)
            ->value('status') === 'retired',
        'Version status is not retired.'
    );
});

// 7. Wrong Plan
$wrongPlanVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => 104,
    'status' => 'draft',
]);

$run('Version belonging to another Plan returns 404', function () use (
    $service,
    $actorId,
    $wrongPlanVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            999,
            $wrongPlanVersionId,
            $actorId,
            'test-wrong-plan-001'
        ),
        404
    );
});

// 8. Invalid transition
$invalidVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => 105,
    'status' => 'draft',
]);

$run('Invalid transition returns 409', function () use (
    $service,
    $actorId,
    $invalidVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->retire(
            105,
            $invalidVersionId,
            $actorId,
            'test-invalid-001'
        ),
        409
    );
});

echo "\n=== SUMMARY ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed === 0 ? 0 : 1);