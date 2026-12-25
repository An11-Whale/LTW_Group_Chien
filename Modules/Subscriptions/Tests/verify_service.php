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

// Minimal User table for the Approval actor foreign key.
$schema->create('users', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->string('name');
});

// Isolated Plan fixture.
// Fields follow the technical contract used by PlanApprovalService.
$schema->create('sub_plans', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->string('code')->unique();
    $table->unsignedBigInteger('active_version_id')->nullable();
    $table->unsignedInteger('revision')->default(1);
    $table->timestamps();
});

// Isolated Version fixture.
// Fields follow Member 2's Migration.
$schema->create('sub_plan_versions', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();

    $table->foreignId('plan_id')
        ->constrained('sub_plans');

    $table->unsignedInteger('version_no');
    $table->string('status', 20)->default('draft');

    $table->decimal('price', 15, 2)->nullable();
    $table->string('currency', 3)->nullable();
    $table->string('billing_cycle', 20)->nullable();

    $table->dateTime('effective_from')->nullable();
    $table->dateTime('effective_to')->nullable();

    $table->text('pause_policy')->nullable();
    $table->text('renewal_policy')->nullable();

    $table->unsignedInteger('revision')->default(1);
    $table->string('change_reason', 500)->nullable();

    $table->string('idempotency_key', 64);
    $table->string('request_hash', 64);

    $table->unsignedBigInteger('created_by');
    $table->unsignedBigInteger('updated_by')->nullable();

    $table->timestamps();

    $table->unique(['plan_id', 'version_no']);
    $table->unique(['plan_id', 'idempotency_key']);
});

// Run the actual Approval migration on isolated SQLite.
$migrationPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_24_193141_create_sub_plan_approvals_table.php';

$migration = require $migrationPath;
$migration->up();

// Run the actual approval metadata migration on isolated SQLite.
$metadataMigrationPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php';

$metadataMigration = require $metadataMigrationPath;
$metadataMigration->up();

// Create a test actor.
$actorId = (int) $db->table('users')->insertGetId([
    'name' => 'Approval Test User',
]);

$service = new \Modules\Subscriptions\Services\PlanApprovalService(
    new \Modules\Subscriptions\Services\ApprovalStateMachine(),
    new \Modules\Subscriptions\Repositories\PlanApprovalRepository()
);

$passed = 0;
$failed = 0;

// Assertions.
$assert = static function (
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new \RuntimeException($message);
    }
};

// Test runner.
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

// Expect a specific HTTP status.
$expectHttpStatus = static function (
    callable $callback,
    int $expectedStatus
): void {
    try {
        $callback();
    } catch (
        \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception
    ) {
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

// Plan fixture factory.
$createPlan = static function (
    ?int $activeVersionId = null
) use ($db): int {
    static $sequence = 0;

    return (int) $db->table('sub_plans')->insertGetId([
        'code' => 'TEST-PLAN-' . (++$sequence),
        'active_version_id' => $activeVersionId,
        'revision' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
};

// Version fixture factory.
$createVersion = static function (
    int $planId,
    string $status = 'draft',
    int $revision = 1,
    bool $completeBilling = true
) use ($db, $actorId): int {
    static $sequence = 0;

    $sequence++;
    $key = hash('sha256', 'fixture-' . $planId . '-' . $sequence);
    $now = now();

    return (int) $db->table('sub_plan_versions')->insertGetId([
        'plan_id' => $planId,
        'version_no' => $sequence,
        'status' => $status,

        'price' => $completeBilling ? '100.00' : null,
        'currency' => 'VND',
        'billing_cycle' => 'monthly',

        'effective_from' => '2026-12-25 00:00:00',
        'effective_to' => null,

        'pause_policy' => null,
        'renewal_policy' => null,

        'revision' => $revision,
        'change_reason' => null,

        'idempotency_key' => $key,
        'request_hash' => hash('sha256', $key),

        'created_by' => $actorId,
        'updated_by' => null,

        'created_at' => $now,
        'updated_at' => $now,
    ]);
};

echo "=== APPROVAL SERVICE TEST ===\n\n";

// --------------------------------------------------
// 1. Submit
// --------------------------------------------------

$submitPlanId = $createPlan();
$submitVersionId = $createVersion($submitPlanId);

$submitApprovalId = null;

$run('Submit changes draft to pending_approval', function () use (
    $service,
    $db,
    $actorId,
    $submitPlanId,
    $submitVersionId,
    $assert,
    &$submitApprovalId
): void {
    $approval = $service->submit(
        $submitPlanId,
        $submitVersionId,
        $actorId,
        'test-submit-001',
        1
    );

    $submitApprovalId = (int) $approval->id;

    $version = $db->table('sub_plan_versions')
        ->where('id', $submitVersionId)
        ->first();

    $assert(
        $version->status === 'pending_approval',
        'Version status was not updated.'
    );

    $assert(
        (int) $version->revision === 2,
        'Version revision was not incremented.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('id', $submitApprovalId)
            ->exists(),
        'Approval history was not created.'
    );
});

// --------------------------------------------------
// 2. Idempotency replay
// --------------------------------------------------

$run('Same idempotency key returns existing history', function () use (
    $service,
    $db,
    $actorId,
    $submitPlanId,
    $submitVersionId,
    $assert,
    $submitApprovalId
): void {
    // Expected revision remains 1 intentionally.
    // An identical replay must return history before checking stale revision.
    $approval = $service->submit(
        $submitPlanId,
        $submitVersionId,
        $actorId,
        'test-submit-001',
        1
    );

    $assert(
        (int) $approval->id === $submitApprovalId,
        'Existing Approval record was not returned.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('idempotency_key', 'test-submit-001')
            ->count() === 1,
        'Duplicate Approval history was created.'
    );
});

// --------------------------------------------------
// 3. Idempotency key reuse conflict
// --------------------------------------------------

$run('Reusing key for a different action returns 409', function () use (
    $service,
    $actorId,
    $submitPlanId,
    $submitVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->approve(
            $submitPlanId,
            $submitVersionId,
            $actorId,
            'test-submit-001',
            2
        ),
        409
    );
});

// --------------------------------------------------
// 4. Approve
// --------------------------------------------------

$run('Approve changes status and records actor history', function () use (
    $service,
    $db,
    $actorId,
    $submitPlanId,
    $submitVersionId,
    $assert
): void {
    $approval = $service->approve(
        $submitPlanId,
        $submitVersionId,
        $actorId,
        'test-approve-001',
        2,
        'Đã kiểm tra thông tin gói dịch vụ.'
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
        'Approved user was not recorded correctly.'
    );

    $assert(
        $version->approved_at !== null,
        'Approval timestamp was not recorded on plan version.'
    );

    $assert(
        (int) $version->revision === 3,
        'Revision was not incremented after approval.'
    );

    $assert(
        (int) $approval->actor_id === $actorId,
        'Approval actor is incorrect.'
    );

    $assert(
        $approval->reason === 'Đã kiểm tra thông tin gói dịch vụ.',
        'Approval note was not saved.'
    );

    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Approve,
        'Approval action Enum is incorrect.'
    );

    $assert(
        $approval->created_at !== null,
        'Approval timestamp was not recorded.'
    );
});

// --------------------------------------------------
// 5. Reject
// --------------------------------------------------

$rejectPlanId = $createPlan();
$rejectVersionId = $createVersion(
    $rejectPlanId,
    'pending_approval'
);

$run('Reject changes status and saves reason', function () use (
    $service,
    $db,
    $actorId,
    $rejectPlanId,
    $rejectVersionId,
    $assert
): void {
    $approval = $service->reject(
        $rejectPlanId,
        $rejectVersionId,
        $actorId,
        'test-reject-001',
        1,
        'Thiếu thông tin điều kiện thu phí.'
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $rejectVersionId)
        ->first();

    $assert(
        $version->status === 'rejected',
        'Version status is not rejected.'
    );

    $assert(
        (int) $version->revision === 2,
        'Revision was not incremented after rejection.'
    );

    $assert(
        $approval->reason === 'Thiếu thông tin điều kiện thu phí.',
        'Reject reason was not saved.'
    );
});

// --------------------------------------------------
// 6. Revise rejected version back to draft
// --------------------------------------------------

$run('Revise changes rejected back to draft', function () use (
    $service,
    $db,
    $actorId,
    $rejectPlanId,
    $rejectVersionId,
    $assert
): void {
    $approval = $service->revise(
        $rejectPlanId,
        $rejectVersionId,
        $actorId,
        'test-revise-001',
        2,
        'Đã tiếp nhận lý do từ chối, mở lại để chỉnh sửa.'
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $rejectVersionId)
        ->first();

    $assert(
        $version->status === 'draft',
        'Version did not return to draft.'
    );

    $assert(
        (int) $version->revision === 3,
        'Revision was not incremented after Revise.'
    );

    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Revise,
        'Revise action was not saved.'
    );
});

// --------------------------------------------------
// 7. Submit again after Revise
// --------------------------------------------------

$run('Revised draft can be submitted again', function () use (
    $service,
    $db,
    $actorId,
    $rejectPlanId,
    $rejectVersionId,
    $assert
): void {
    $service->submit(
        $rejectPlanId,
        $rejectVersionId,
        $actorId,
        'test-resubmit-001',
        3
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $rejectVersionId)
        ->first();

    $assert(
        $version->status === 'pending_approval',
        'Revised version was not submitted again.'
    );

    $assert(
        (int) $version->revision === 4,
        'Revision was not incremented after re-submit.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('plan_version_id', $rejectVersionId)
            ->count() === 3,
        'Reject, Revise and Submit history was not preserved.'
    );
});

// --------------------------------------------------
// 8. Submit missing billing information
// --------------------------------------------------

$missingPlanId = $createPlan();
$missingVersionId = $createVersion(
    $missingPlanId,
    'draft',
    1,
    false
);

$run('Submit missing price returns 422 without changing version', function () use (
    $service,
    $db,
    $actorId,
    $missingPlanId,
    $missingVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $missingPlanId,
            $missingVersionId,
            $actorId,
            'test-missing-price-001',
            1
        ),
        422
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $missingVersionId)
        ->first();

    $assert(
        $version->status === 'draft'
        && (int) $version->revision === 1,
        'Invalid Submit changed the version.'
    );

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'test-missing-price-001')
            ->exists(),
        'Invalid Submit created Approval history.'
    );
});

// --------------------------------------------------
// 9. Publish
// --------------------------------------------------

$publishPlanId = $createPlan();
$publishVersionId = $createVersion(
    $publishPlanId,
    'approved'
);

$run('Publish updates status and active_version_id', function () use (
    $service,
    $db,
    $actorId,
    $publishPlanId,
    $publishVersionId,
    $assert
): void {
    $approval = $service->publish(
        $publishPlanId,
        $publishVersionId,
        $actorId,
        'test-publish-001',
        1
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $publishVersionId)
        ->first();

    $plan = $db->table('sub_plans')
        ->where('id', $publishPlanId)
        ->first();

    $assert(
        $version->status === 'published',
        'Version status is not published.'
    );

    $assert(
        (int) $version->revision === 2,
        'Revision was not incremented after Publish.'
    );

    $assert(
        (int) $plan->active_version_id === $publishVersionId,
        'Plan active_version_id was not updated.'
    );

    $assert(
        (int) $plan->revision === 2,
        'Plan revision was not incremented.'
    );

    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Publish,
        'Publish action was not recorded.'
    );
});

// --------------------------------------------------
// 10. Retire the active version must fail
// --------------------------------------------------

$run('Retire active version returns 409', function () use (
    $service,
    $db,
    $actorId,
    $publishPlanId,
    $publishVersionId,
    $assert,
    $expectHttpStatus
): void {
    $historyBefore = $db->table('sub_plan_approvals')
        ->where('plan_version_id', $publishVersionId)
        ->count();

    $expectHttpStatus(
        fn () => $service->retire(
            $publishPlanId,
            $publishVersionId,
            $actorId,
            'test-retire-active-001',
            2,
            'Không được nghỉ phiên bản đang hoạt động.'
        ),
        409
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $publishVersionId)
        ->first();

    $assert(
        $version->status === 'published'
        && (int) $version->revision === 2,
        'Rejected Retire changed the active version.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('plan_version_id', $publishVersionId)
            ->count() === $historyBefore,
        'Rejected Retire created history.'
    );
});

// --------------------------------------------------
// 11. Retire an old, non-active version
// --------------------------------------------------

$retirePlanId = $createPlan();
$oldVersionId = $createVersion(
    $retirePlanId,
    'published'
);
$activeReplacementId = $createVersion(
    $retirePlanId,
    'published'
);

$db->table('sub_plans')
    ->where('id', $retirePlanId)
    ->update([
        'active_version_id' => $activeReplacementId,
    ]);

$run('Retire old non-active version succeeds', function () use (
    $service,
    $db,
    $actorId,
    $retirePlanId,
    $oldVersionId,
    $activeReplacementId,
    $assert
): void {
    $service->retire(
        $retirePlanId,
        $oldVersionId,
        $actorId,
        'test-retire-old-001',
        1,
        'Phiên bản cũ đã được thay thế.'
    );

    $oldVersion = $db->table('sub_plan_versions')
        ->where('id', $oldVersionId)
        ->first();

    $plan = $db->table('sub_plans')
        ->where('id', $retirePlanId)
        ->first();

    $assert(
        $oldVersion->status === 'retired',
        'Old version was not retired.'
    );

    $assert(
        (int) $oldVersion->revision === 2,
        'Old version revision was not incremented.'
    );

    $assert(
        (int) $plan->active_version_id === $activeReplacementId,
        'Retiring the old version changed the active pointer.'
    );
});

// --------------------------------------------------
// 12. Version belonging to another Plan
// --------------------------------------------------

$ownerPlanId = $createPlan();
$otherPlanId = $createPlan();
$wrongPlanVersionId = $createVersion($ownerPlanId);

$run('Version belonging to another Plan returns 404', function () use (
    $service,
    $actorId,
    $otherPlanId,
    $wrongPlanVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $otherPlanId,
            $wrongPlanVersionId,
            $actorId,
            'test-wrong-plan-001',
            1
        ),
        404
    );
});

// --------------------------------------------------
// 13. Invalid transition
// --------------------------------------------------

$invalidPlanId = $createPlan();
$invalidVersionId = $createVersion(
    $invalidPlanId,
    'draft'
);

$run('Retire draft version returns 409', function () use (
    $service,
    $actorId,
    $invalidPlanId,
    $invalidVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->retire(
            $invalidPlanId,
            $invalidVersionId,
            $actorId,
            'test-invalid-transition-001',
            1
        ),
        409
    );
});

// --------------------------------------------------
// 14. Stale revision
// --------------------------------------------------

$stalePlanId = $createPlan();
$staleVersionId = $createVersion(
    $stalePlanId,
    'draft',
    2
);

$run('Stale revision returns 409', function () use (
    $service,
    $actorId,
    $stalePlanId,
    $staleVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $stalePlanId,
            $staleVersionId,
            $actorId,
            'test-stale-revision-001',
            1
        ),
        409
    );
});

// --------------------------------------------------
// 15. Transaction rollback when history insert fails
// --------------------------------------------------

$rollbackPlanId = $createPlan();
$rollbackVersionId = $createVersion($rollbackPlanId);

$run('Failed history insert rolls back version update', function () use (
    $service,
    $db,
    $actorId,
    $rollbackPlanId,
    $rollbackVersionId,
    $assert
): void {
    $db->unprepared("
        CREATE TRIGGER fail_approval_history_insert
        BEFORE INSERT ON sub_plan_approvals
        WHEN NEW.idempotency_key = 'test-rollback-001'
        BEGIN
            SELECT RAISE(ABORT, 'Forced Approval history failure');
        END
    ");

    $exceptionCaught = false;

    try {
        $service->submit(
            $rollbackPlanId,
            $rollbackVersionId,
            $actorId,
            'test-rollback-001',
            1
        );
    } catch (\Illuminate\Database\QueryException $exception) {
        $exceptionCaught = true;
    } finally {
        $db->unprepared(
            'DROP TRIGGER IF EXISTS fail_approval_history_insert'
        );
    }

    $version = $db->table('sub_plan_versions')
        ->where('id', $rollbackVersionId)
        ->first();

    $assert(
        $exceptionCaught,
        'Expected history insert to fail.'
    );

    $assert(
        $version->status === 'draft'
        && (int) $version->revision === 1,
        'Version update was not rolled back.'
    );

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'test-rollback-001')
            ->exists(),
        'Unexpected Approval history remained after rollback.'
    );
});

// --------------------------------------------------
// Summary
// --------------------------------------------------

echo "\n=== SUMMARY ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed === 0 ? 0 : 1);
