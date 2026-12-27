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

// Create users before running the actual migrations.
$schema->create('users', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->string('name');
});

// Run the current Leader baseline migration.
$baselinePath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_24_000001_create_sub_plan_tables.php';

$baselineMigration = require $baselinePath;
$baselineMigration->up();

// Run Migration B. Do not run the old Migration A.
$metadataPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php';

$metadataMigration = require $metadataPath;
$metadataMigration->up();

// Create isolated test actors.
$submitterId = (int) $db->table('users')->insertGetId([
    'name' => 'Approval Test Submitter',
]);

$approverId = (int) $db->table('users')->insertGetId([
    'name' => 'Approval Test Approver',
]);

$otherActorId = (int) $db->table('users')->insertGetId([
    'name' => 'Approval Test Other Actor',
]);

$service = new \Modules\Subscriptions\Services\PlanApprovalService(
    new \Modules\Subscriptions\Services\ApprovalStateMachine(),
    new \Modules\Subscriptions\Repositories\PlanApprovalRepository()
);

// --------------------------------------------------
// Test helpers
// --------------------------------------------------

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
        echo "[PASS] {$name}" . PHP_EOL;
        $passed++;
    } catch (\Throwable $exception) {
        echo "[FAIL] {$name}: {$exception->getMessage()}" . PHP_EOL;
        $failed++;
    }
};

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
                'Expected HTTP ' . $expectedStatus
                . ', received ' . $exception->getStatusCode()
            );
        }

        return;
    }

    throw new \RuntimeException(
        "Expected HTTP {$expectedStatus}, but no HTTP exception was thrown."
    );
};

// --------------------------------------------------
// Fixture factories
// --------------------------------------------------

$createPlan = static function (
    string $status = 'draft'
) use ($db, $submitterId): int {
    static $sequence = 0;

    $sequence++;

    return (int) $db->table('sub_plans')->insertGetId([
        'code' => 'APPROVAL-TEST-' . $sequence,
        'name' => 'Approval Test Plan ' . $sequence,
        'description' => 'Isolated approval test fixture',
        'status' => $status,
        'active_version_id' => null,
        'revision' => 1,
        'request_key' => null,
        'created_by' => $submitterId,
        'updated_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
};

$createVersion = static function (
    int $planId,
    string $status = 'draft',
    ?int $creatorId = null,
    array $overrides = []
) use ($db, $submitterId): int {
    static $sequence = 0;

    $sequence++;

    $now = now();

    $attributes = [
        'plan_id' => $planId,
        'version_no' => $sequence,
        'status' => $status,
        'price' => '100.00',
        'currency' => 'VND',
        'billing_cycle' => 'month',
        'effective_from' => '2026-12-25',
        'effective_to' => null,
        'renewal_policy' => null,
        'pause_policy' => null,
        'revision' => 1,
        'request_key' => null,
        'created_by' => $creatorId ?? $submitterId,
        'published_at' => null,
        'approved_by' => null,
        'approved_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ];

    $attributes = array_replace($attributes, $overrides);

    return (int) $db->table('sub_plan_versions')
        ->insertGetId($attributes);
};

echo PHP_EOL;
echo "=== APPROVAL SERVICE TEST ===" . PHP_EOL;
echo "Database: isolated SQLite in-memory" . PHP_EOL;
echo PHP_EOL;

// --------------------------------------------------
// 1. Submit
// --------------------------------------------------

$submitPlanId = $createPlan();
$submitVersionId = $createVersion($submitPlanId);

$submitApprovalId = null;

$run('Submit changes Draft to PendingApproval and records history', function () use (
    $service,
    $db,
    $submitterId,
    $submitPlanId,
    $submitVersionId,
    $assert,
    &$submitApprovalId
): void {
    $approval = $service->submit(
        $submitPlanId,
        $submitVersionId,
        $submitterId,
        'svc-submit-001',
        1
    );

    $submitApprovalId = (int) $approval->id;

    $version = $db->table('sub_plan_versions')
        ->where('id', $submitVersionId)
        ->first();

    $history = $db->table('sub_plan_approvals')
        ->where('id', $submitApprovalId)
        ->first();

    $assert($version->status === 'pending_approval', 'Version status is incorrect.');
    $assert((int) $version->revision === 2, 'Version revision was not incremented.');
    $assert($history !== null, 'Approval history was not created.');
    $assert((int) $history->acted_by === $submitterId, 'Submit actor is incorrect.');
    $assert($history->action === 'submit', 'History action is incorrect.');

    $assert(
        $db->table('sub_audits')
            ->where('entity_type', 'sub_plan_versions')
            ->where('entity_id', $submitVersionId)
            ->where('action', 'submit')
            ->exists(),
        'Version audit was not created.'
    );
});

// --------------------------------------------------
// 2. Idempotency replay
// --------------------------------------------------

$run('Identical idempotency replay returns existing history', function () use (
    $service,
    $db,
    $submitterId,
    $submitPlanId,
    $submitVersionId,
    $submitApprovalId,
    $assert
): void {
    $approval = $service->submit(
        $submitPlanId,
        $submitVersionId,
        $submitterId,
        'svc-submit-001',
        1
    );

    $assert(
        (int) $approval->id === $submitApprovalId,
        'Existing history was not returned.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('idempotency_key', 'svc-submit-001')
            ->count() === 1,
        'Duplicate history was created.'
    );
});

// --------------------------------------------------
// 3. Idempotency key conflict
// --------------------------------------------------

$run('Reusing idempotency key for another action returns 409', function () use (
    $service,
    $submitPlanId,
    $submitVersionId,
    $approverId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->approve(
            $submitPlanId,
            $submitVersionId,
            $approverId,
            'svc-submit-001',
            2
        ),
        409
    );
});

// --------------------------------------------------
// 4. Stale revision
// --------------------------------------------------

$stalePlanId = $createPlan();
$staleVersionId = $createVersion(
    $stalePlanId,
    'draft',
    null,
    ['revision' => 2]
);

$run('Stale revision returns 409 without changing Version', function () use (
    $service,
    $db,
    $submitterId,
    $stalePlanId,
    $staleVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $stalePlanId,
            $staleVersionId,
            $submitterId,
            'svc-stale-001',
            1
        ),
        409
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $staleVersionId)
        ->first();

    $assert($version->status === 'draft', 'Stale request changed Version status.');
    $assert((int) $version->revision === 2, 'Stale request changed revision.');
});

// --------------------------------------------------
// 5. Missing price
// --------------------------------------------------

$missingPlanId = $createPlan();
$missingVersionId = $createVersion(
    $missingPlanId,
    'draft',
    null,
    ['price' => null]
);

$run('Submit without price returns 422', function () use (
    $service,
    $db,
    $submitterId,
    $missingPlanId,
    $missingVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $missingPlanId,
            $missingVersionId,
            $submitterId,
            'svc-missing-price',
            1
        ),
        422
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $missingVersionId)
        ->first();

    $assert($version->status === 'draft', 'Invalid Submit changed status.');
    $assert((int) $version->revision === 1, 'Invalid Submit changed revision.');

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'svc-missing-price')
            ->exists(),
        'Invalid Submit created Approval history.'
    );
});

// --------------------------------------------------
// 6. Invalid currency
// --------------------------------------------------

$currencyPlanId = $createPlan();
$currencyVersionId = $createVersion(
    $currencyPlanId,
    'draft',
    null,
    ['currency' => 'EUR']
);

$run('Submit with unsupported currency returns 422', function () use (
    $service,
    $submitterId,
    $currencyPlanId,
    $currencyVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $currencyPlanId,
            $currencyVersionId,
            $submitterId,
            'svc-invalid-currency',
            1
        ),
        422
    );
});

// --------------------------------------------------
// 7. Invalid billing cycle
// --------------------------------------------------

$cyclePlanId = $createPlan();
$cycleVersionId = $createVersion(
    $cyclePlanId,
    'draft',
    null,
    ['billing_cycle' => 'monthly']
);

$run('Submit with unsupported billing cycle returns 422', function () use (
    $service,
    $submitterId,
    $cyclePlanId,
    $cycleVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $cyclePlanId,
            $cycleVersionId,
            $submitterId,
            'svc-invalid-cycle',
            1
        ),
        422
    );
});

// --------------------------------------------------
// 8. Invalid effective date range
// --------------------------------------------------

$datePlanId = $createPlan();
$dateVersionId = $createVersion(
    $datePlanId,
    'draft',
    null,
    [
        'effective_from' => '2026-12-25',
        'effective_to' => '2026-12-01',
    ]
);

$run('Submit with effective_to before effective_from returns 422', function () use (
    $service,
    $submitterId,
    $datePlanId,
    $dateVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $datePlanId,
            $dateVersionId,
            $submitterId,
            'svc-invalid-date',
            1
        ),
        422
    );
});

// --------------------------------------------------
// 9. Approve
// --------------------------------------------------

$approvePlanId = $createPlan();
$approveVersionId = $createVersion($approvePlanId);

$run('Approve records approver metadata and history', function () use (
    $service,
    $db,
    $submitterId,
    $approverId,
    $approvePlanId,
    $approveVersionId,
    $assert
): void {
    $service->submit(
        $approvePlanId,
        $approveVersionId,
        $submitterId,
        'svc-approve-submit',
        1
    );

    $approval = $service->approve(
        $approvePlanId,
        $approveVersionId,
        $approverId,
        'svc-approve-001',
        2,
        'Billing information checked.'
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $approveVersionId)
        ->first();

    $assert($version->status === 'approved', 'Version is not approved.');
    $assert((int) $version->revision === 3, 'Approve revision is incorrect.');
    $assert((int) $version->approved_by === $approverId, 'approved_by is incorrect.');
    $assert($version->approved_at !== null, 'approved_at was not recorded.');
    $assert((int) $approval->acted_by === $approverId, 'Approval actor is incorrect.');
    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Approve,
        'Approval action Enum is incorrect.'
    );
$assert(
    $approval->reason === 'Billing information checked.',
    'Approval reason was not saved.'
);
});

// --------------------------------------------------
// 10. Prevent self-approval
// --------------------------------------------------

$selfPlanId = $createPlan();
$selfVersionId = $createVersion(
    $selfPlanId,
    'draft',
    $approverId
);

$run('Creator cannot approve their own Version', function () use (
    $service,
    $db,
    $submitterId,
    $approverId,
    $selfPlanId,
    $selfVersionId,
    $assert,
    $expectHttpStatus
): void {
    $service->submit(
        $selfPlanId,
        $selfVersionId,
        $submitterId,
        'svc-self-submit',
        1
    );

    $expectHttpStatus(
        fn () => $service->approve(
            $selfPlanId,
            $selfVersionId,
            $approverId,
            'svc-self-approve',
            2
        ),
        403
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $selfVersionId)
        ->first();

    $assert($version->status === 'pending_approval', 'Self-approval changed status.');
    $assert($version->approved_by === null, 'Self-approval recorded an approver.');
});

// --------------------------------------------------
// 11. Reject
// --------------------------------------------------

$rejectPlanId = $createPlan();
$rejectVersionId = $createVersion($rejectPlanId);

$run('Reject records reason and changes status', function () use (
    $service,
    $db,
    $submitterId,
    $approverId,
    $rejectPlanId,
    $rejectVersionId,
    $assert
): void {
    $service->submit(
        $rejectPlanId,
        $rejectVersionId,
        $submitterId,
        'svc-reject-submit',
        1
    );

    $approval = $service->reject(
        $rejectPlanId,
        $rejectVersionId,
        $approverId,
        'svc-reject-001',
        2,
        '  Missing billing conditions.  '
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $rejectVersionId)
        ->first();

    $assert($version->status === 'rejected', 'Version is not rejected.');
    $assert((int) $version->revision === 3, 'Reject revision is incorrect.');
    $assert(
        $approval->reason === 'Missing billing conditions.',
        'Reject reason was not trimmed and saved correctly.'
    );
});

// --------------------------------------------------
// 12. Reject requires a reason
// --------------------------------------------------

$emptyReasonPlanId = $createPlan();
$emptyReasonVersionId = $createVersion(
    $emptyReasonPlanId,
    'pending_approval'
);

$run('Reject without a reason returns 422', function () use (
    $service,
    $db,
    $approverId,
    $emptyReasonPlanId,
    $emptyReasonVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->reject(
            $emptyReasonPlanId,
            $emptyReasonVersionId,
            $approverId,
            'svc-empty-reason',
            1,
            ''
        ),
        422
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $emptyReasonVersionId)
        ->first();

    $assert($version->status === 'pending_approval', 'Empty reason changed status.');
});

// --------------------------------------------------
// 13. Publish before approval
// --------------------------------------------------

$earlyPublishPlanId = $createPlan();
$earlyPublishVersionId = $createVersion($earlyPublishPlanId);

$run('Publish before approval returns 409', function () use (
    $service,
    $db,
    $approverId,
    $earlyPublishPlanId,
    $earlyPublishVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->publish(
            $earlyPublishPlanId,
            $earlyPublishVersionId,
            $approverId,
            'svc-publish-early',
            1
        ),
        409
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $earlyPublishVersionId)
        ->first();

    $plan = $db->table('sub_plans')
        ->where('id', $earlyPublishPlanId)
        ->first();

    $assert($version->status === 'draft', 'Early Publish changed Version status.');
    $assert($plan->status === 'draft', 'Early Publish activated Plan.');
    $assert($plan->active_version_id === null, 'Early Publish changed active version.');
});

// --------------------------------------------------
// 14. Full Submit -> Approve -> Publish workflow
// --------------------------------------------------

$publishPlanId = $createPlan();
$publishVersionId = $createVersion($publishPlanId);

$run('Full workflow publishes Version and activates Plan', function () use (
    $service,
    $db,
    $submitterId,
    $approverId,
    $publishPlanId,
    $publishVersionId,
    $assert
): void {
    $service->submit(
        $publishPlanId,
        $publishVersionId,
        $submitterId,
        'svc-flow-submit',
        1
    );

    $service->approve(
        $publishPlanId,
        $publishVersionId,
        $approverId,
        'svc-flow-approve',
        2
    );

    $approval = $service->publish(
        $publishPlanId,
        $publishVersionId,
        $approverId,
        'svc-flow-publish',
        3
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $publishVersionId)
        ->first();

    $plan = $db->table('sub_plans')
        ->where('id', $publishPlanId)
        ->first();

    $assert($version->status === 'published', 'Version is not published.');
    $assert((int) $version->revision === 4, 'Version revision is incorrect.');
    $assert($version->published_at !== null, 'published_at was not recorded.');

    $assert($plan->status === 'active', 'Plan did not become active.');
    $assert((int) $plan->active_version_id === $publishVersionId, 'Active version pointer is incorrect.');
    $assert((int) $plan->revision === 2, 'Plan revision was not incremented.');
    $assert((int) $plan->updated_by === $approverId, 'Plan updated_by is incorrect.');

    $assert(
        $approval->action === \Modules\Subscriptions\Enums\ApprovalAction::Publish,
        'Publish action was not recorded.'
    );

    $assert(
        $db->table('sub_plan_approvals')
            ->where('plan_version_id', $publishVersionId)
            ->count() === 3,
        'The three approval workflow history records were not preserved.'
    );

    $assert(
        $db->table('sub_audits')
            ->where('entity_type', 'sub_plan_versions')
            ->where('entity_id', $publishVersionId)
            ->count() === 3,
        'Version audit history is incomplete.'
    );

    $assert(
        $db->table('sub_audits')
            ->where('entity_type', 'sub_plans')
            ->where('entity_id', $publishPlanId)
            ->where('action', 'publish_version')
            ->exists(),
        'Plan Publish audit was not created.'
    );
});

// --------------------------------------------------
// 15. Retired Plan cannot be published
// --------------------------------------------------

$retiredPlanId = $createPlan('retired');
$retiredVersionId = $createVersion(
    $retiredPlanId,
    'approved'
);

$run('Publish on a retired Plan returns 409', function () use (
    $service,
    $db,
    $approverId,
    $retiredPlanId,
    $retiredVersionId,
    $assert,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->publish(
            $retiredPlanId,
            $retiredVersionId,
            $approverId,
            'svc-retired-publish',
            1
        ),
        409
    );

    $version = $db->table('sub_plan_versions')
        ->where('id', $retiredVersionId)
        ->first();

    $assert($version->status === 'approved', 'Retired Plan Publish changed Version.');
});

// --------------------------------------------------
// 16. Version belonging to another Plan
// --------------------------------------------------

$ownerPlanId = $createPlan();
$otherPlanId = $createPlan();
$wrongPlanVersionId = $createVersion($ownerPlanId);

$run('Version belonging to another Plan returns 404', function () use (
    $service,
    $submitterId,
    $otherPlanId,
    $wrongPlanVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $otherPlanId,
            $wrongPlanVersionId,
            $submitterId,
            'svc-wrong-plan',
            1
        ),
        404
    );
});

// --------------------------------------------------
// 17. Missing Plan
// --------------------------------------------------

$run('Missing Plan returns 404', function () use (
    $service,
    $submitterId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            999999,
            1,
            $submitterId,
            'svc-missing-plan',
            1
        ),
        404
    );
});

// --------------------------------------------------
// 18. Missing Version
// --------------------------------------------------

$missingVersionPlanId = $createPlan();

$run('Missing Version returns 404', function () use (
    $service,
    $submitterId,
    $missingVersionPlanId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->submit(
            $missingVersionPlanId,
            999999,
            $submitterId,
            'svc-missing-version',
            1
        ),
        404
    );
});

// --------------------------------------------------
// 19. Invalid state transition
// --------------------------------------------------

$invalidPlanId = $createPlan();
$invalidVersionId = $createVersion($invalidPlanId);

$run('Approve a Draft Version returns 409', function () use (
    $service,
    $approverId,
    $invalidPlanId,
    $invalidVersionId,
    $expectHttpStatus
): void {
    $expectHttpStatus(
        fn () => $service->approve(
            $invalidPlanId,
            $invalidVersionId,
            $approverId,
            'svc-invalid-approve',
            1
        ),
        409
    );
});

// --------------------------------------------------
// 20. Transaction rollback when Approval history fails
// --------------------------------------------------

$rollbackHistoryPlanId = $createPlan();
$rollbackHistoryVersionId = $createVersion($rollbackHistoryPlanId);

$run('Failed Approval history insert rolls back Version and Audit', function () use (
    $service,
    $db,
    $submitterId,
    $rollbackHistoryPlanId,
    $rollbackHistoryVersionId,
    $assert
): void {
    $db->unprepared("
        CREATE TRIGGER fail_approval_history_insert
        BEFORE INSERT ON sub_plan_approvals
        WHEN NEW.idempotency_key = 'svc-rollback-history'
        BEGIN
            SELECT RAISE(ABORT, 'Forced Approval history failure');
        END
    ");

    $exceptionCaught = false;

    try {
        $service->submit(
            $rollbackHistoryPlanId,
            $rollbackHistoryVersionId,
            $submitterId,
            'svc-rollback-history',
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
        ->where('id', $rollbackHistoryVersionId)
        ->first();

    $assert($exceptionCaught, 'Expected Approval history insert to fail.');
    $assert($version->status === 'draft', 'Version update was not rolled back.');
    $assert((int) $version->revision === 1, 'Version revision was not rolled back.');

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'svc-rollback-history')
            ->exists(),
        'Approval history remained after rollback.'
    );

    $assert(
        !$db->table('sub_audits')
            ->where('entity_type', 'sub_plan_versions')
            ->where('entity_id', $rollbackHistoryVersionId)
            ->exists(),
        'Version audit remained after rollback.'
    );
});

// --------------------------------------------------
// 21. Transaction rollback when Audit insert fails
// --------------------------------------------------

$rollbackAuditPlanId = $createPlan();
$rollbackAuditVersionId = $createVersion($rollbackAuditPlanId);

$run('Failed Audit insert rolls back Version and Approval history', function () use (
    $service,
    $db,
    $submitterId,
    $rollbackAuditPlanId,
    $rollbackAuditVersionId,
    $assert
): void {
    $db->unprepared("
        CREATE TRIGGER fail_version_audit_insert
        BEFORE INSERT ON sub_audits
        WHEN NEW.entity_type = 'sub_plan_versions'
         AND NEW.entity_id = {$rollbackAuditVersionId}
        BEGIN
            SELECT RAISE(ABORT, 'Forced Version audit failure');
        END
    ");

    $exceptionCaught = false;

    try {
        $service->submit(
            $rollbackAuditPlanId,
            $rollbackAuditVersionId,
            $submitterId,
            'svc-rollback-audit',
            1
        );
    } catch (\Illuminate\Database\QueryException $exception) {
        $exceptionCaught = true;
    } finally {
        $db->unprepared(
            'DROP TRIGGER IF EXISTS fail_version_audit_insert'
        );
    }

    $version = $db->table('sub_plan_versions')
        ->where('id', $rollbackAuditVersionId)
        ->first();

    $assert($exceptionCaught, 'Expected Version audit insert to fail.');
    $assert($version->status === 'draft', 'Version update was not rolled back.');

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'svc-rollback-audit')
            ->exists(),
        'Approval history remained after Audit rollback.'
    );
});

// --------------------------------------------------
// 22. Transaction rollback when Publish audit fails
// --------------------------------------------------

$publishRollbackPlanId = $createPlan();

$publishRollbackVersionId = $createVersion(
    $publishRollbackPlanId,
    'approved',
    $submitterId,
    [
        'revision' => 3,
        'approved_by' => $approverId,
        'approved_at' => now(),
        'published_at' => null,
    ]
);

$run('Failed Publish audit rolls back Version, Plan and Approval history', function () use (
    $service,
    $db,
    $approverId,
    $publishRollbackPlanId,
    $publishRollbackVersionId,
    $assert
): void {
    // Fail at the last audit write, after Version, Plan,
    // Plan audit and Approval history have been updated.
    $db->unprepared("
        CREATE TRIGGER fail_publish_version_audit
        BEFORE INSERT ON sub_audits
        WHEN NEW.entity_type = 'sub_plan_versions'
         AND NEW.entity_id = {$publishRollbackVersionId}
         AND NEW.action = 'publish'
        BEGIN
            SELECT RAISE(ABORT, 'Forced Publish audit failure');
        END
    ");

    $exceptionCaught = false;

    try {
        $service->publish(
            $publishRollbackPlanId,
            $publishRollbackVersionId,
            $approverId,
            'svc-rollback-publish-audit',
            3
        );
    } catch (\Illuminate\Database\QueryException $exception) {
        $exceptionCaught = true;
    } finally {
        $db->unprepared(
            'DROP TRIGGER IF EXISTS fail_publish_version_audit'
        );
    }

    $version = $db->table('sub_plan_versions')
        ->where('id', $publishRollbackVersionId)
        ->first();

    $plan = $db->table('sub_plans')
        ->where('id', $publishRollbackPlanId)
        ->first();

    $assert(
        $exceptionCaught,
        'Expected Publish audit insertion to fail.'
    );

    $assert(
        $version->status === 'approved'
        && (int) $version->revision === 3
        && $version->published_at === null,
        'Version Publish changes were not fully rolled back.'
    );

    $assert(
        (int) $version->approved_by === $approverId
        && $version->approved_at !== null,
        'Previous approval metadata was not preserved.'
    );

    $assert(
        $plan->status === 'draft'
        && $plan->active_version_id === null
        && (int) $plan->revision === 1
        && $plan->updated_by === null,
        'Plan Publish changes were not fully rolled back.'
    );

    $assert(
        !$db->table('sub_plan_approvals')
            ->where('idempotency_key', 'svc-rollback-publish-audit')
            ->exists(),
        'Publish approval history remained after rollback.'
    );

    $assert(
        !$db->table('sub_audits')
            ->where('entity_type', 'sub_plans')
            ->where('entity_id', $publishRollbackPlanId)
            ->where('action', 'publish_version')
            ->exists(),
        'Plan audit remained after rollback.'
    );

    $assert(
        !$db->table('sub_audits')
            ->where('entity_type', 'sub_plan_versions')
            ->where('entity_id', $publishRollbackVersionId)
            ->where('action', 'publish')
            ->exists(),
        'Version audit remained after rollback.'
    );
});

// --------------------------------------------------
// Summary
// --------------------------------------------------

echo PHP_EOL;
echo "=== APPROVAL SERVICE TEST SUMMARY ===" . PHP_EOL;
echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total: " . ($passed + $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);