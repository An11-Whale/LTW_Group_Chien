<?php

// Run the HTTP test in an isolated testing environment.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

putenv('CACHE_STORE=array');
$_ENV['CACHE_STORE'] = 'array';
$_SERVER['CACHE_STORE'] = 'array';

putenv('SESSION_DRIVER=array');
$_ENV['SESSION_DRIVER'] = 'array';
$_SERVER['SESSION_DRIVER'] = 'array';

$projectRoot = dirname(__DIR__, 3);

require $projectRoot . '/vendor/autoload.php';

$app = require $projectRoot . '/bootstrap/app.php';

$app->make(
    \Illuminate\Contracts\Console\Kernel::class
)->bootstrap();

if (!$app->environment('testing')) {
    throw new RuntimeException(
        'The application must run in testing environment.'
    );
}

config([
    'database.default' => 'approval_http_test',

    'database.connections.approval_http_test' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ],

    'session.driver' => 'array',
    'cache.default' => 'array',
    'permission.cache.store' => 'array',
]);

// Reset services that may have been resolved before test configuration.
$cacheManager = app(\Illuminate\Cache\CacheManager::class);
$cacheManager->setDefaultDriver('array');

app()->forgetInstance(
    \Spatie\Permission\PermissionRegistrar::class
);

\DB::purge('approval_http_test');
\DB::setDefaultConnection('approval_http_test');

$db = \DB::connection('approval_http_test');
$schema = \Schema::connection('approval_http_test');

// --------------------------------------------------
// 1. Verify module metadata.
// --------------------------------------------------

$moduleConfigPath = $projectRoot
    . '/Modules/Subscriptions/Config/config.php';

if (!is_file($moduleConfigPath)) {
    throw new RuntimeException(
        'Subscriptions module configuration file was not found.'
    );
}

$moduleConfig = require $moduleConfigPath;

if (isset($moduleConfig['enabled']) && !$moduleConfig['enabled']) {
    throw new RuntimeException(
        'Subscriptions module is disabled in its configuration.'
    );
}

// --------------------------------------------------
// 2. Run actual User and Permission migrations.
// --------------------------------------------------

$userMigrationPath = $projectRoot
    . '/database/migrations/2026_12_14_000000_create_users_table.php';

$userMigration = require $userMigrationPath;
$userMigration->up();

$permissionMigrationPath = $projectRoot
    . '/database/migrations/2026_12_14_000002_create_permission_tables.php';

$permissionMigration = require $permissionMigrationPath;
$permissionMigration->up();

// --------------------------------------------------
// 3. Run current Subscriptions migrations.
// --------------------------------------------------

// This baseline already creates:
// sub_plans, sub_plan_versions, sub_plan_entitlements,
// sub_plan_approvals and sub_audits.

$baselinePath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_24_000001_create_sub_plan_tables.php';

$baselineMigration = require $baselinePath;
$baselineMigration->up();

// Migration B adds approved_by and approved_at.
// Do not run the old Migration A.

$metadataPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_25_220315_add_approval_metadata_to_sub_plan_versions_table.php';

$metadataMigration = require $metadataPath;
$metadataMigration->up();

// --------------------------------------------------
// 4. Create isolated permission definitions.
// --------------------------------------------------

$modulePermission = \Spatie\Permission\Models\Permission::findOrCreate(
    'access Subscriptions',
    'web'
);

$approvePermission = \Spatie\Permission\Models\Permission::findOrCreate(
    'subscriptions.plans.approve',
    'web'
);

$managePermission = \Spatie\Permission\Models\Permission::findOrCreate(
    'subscriptions.plans.manage',
    'web'
);

// --------------------------------------------------
// 5. Create isolated non-super-admin test users.
// --------------------------------------------------

$createUser = static function (
    string $name,
    string $email,
    array $permissions
) use (
    $modulePermission,
    $approvePermission,
    $managePermission
): \App\Models\User {
    $user = \App\Models\User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => 'temporary-test-password',
        'is_super_admin' => false,
    ]);

    $permissionMap = [
        'access Subscriptions' => $modulePermission,
        'subscriptions.plans.approve' => $approvePermission,
        'subscriptions.plans.manage' => $managePermission,
    ];

    foreach ($permissions as $permissionName) {
        if (!isset($permissionMap[$permissionName])) {
            throw new RuntimeException(
                'Unknown test permission: ' . $permissionName
            );
        }

        $user->givePermissionTo($permissionMap[$permissionName]);
    }

    app(\Spatie\Permission\PermissionRegistrar::class)
        ->forgetCachedPermissions();

    return $user->fresh();
};

// User A: module access only; cannot Submit or Approve.
$moduleOnlyUser = $createUser(
    'Approval Module Only Test',
    'approval-module-only@example.test',
    [
        'access Subscriptions',
    ]
);

// User B: module access and Approve permission.
$approver = $createUser(
    'Approval Authorized Test',
    'approval-authorized@example.test',
    [
        'access Subscriptions',
        'subscriptions.plans.approve',
    ]
);

// User C: module access and Manage permission.
$submitter = $createUser(
    'Approval Submitter Test',
    'approval-submitter@example.test',
    [
        'access Subscriptions',
        'subscriptions.plans.manage',
    ]
);

// --------------------------------------------------
// 6. Assertion helpers.
// --------------------------------------------------

$passed = 0;
$failed = 0;

$check = static function (
    bool $condition,
    string $message
) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$message}" . PHP_EOL;
        return;
    }

    $failed++;
    echo "[FAIL] {$message}" . PHP_EOL;
};

// --------------------------------------------------
// 7. Permission checks.
// --------------------------------------------------

$check(
    $moduleOnlyUser->can('access Subscriptions'),
    'Module-only user has Subscriptions access'
);

$check(
    !$moduleOnlyUser->can('subscriptions.plans.approve'),
    'Module-only user does not have approval permission'
);

$check(
    !$moduleOnlyUser->can('subscriptions.plans.manage'),
    'Module-only user does not have management permission'
);

$check(
    !$moduleOnlyUser->is_super_admin,
    'Module-only user is not a super administrator'
);

$check(
    $approver->can('subscriptions.plans.approve'),
    'Approver has approval permission'
);

$check(
    !$approver->can('subscriptions.plans.manage'),
    'Approver does not need management permission'
);

$check(
    !$approver->is_super_admin,
    'Approver is not a super administrator'
);

$check(
    $submitter->can('subscriptions.plans.manage'),
    'Submitter has management permission'
);

$check(
    !$submitter->can('subscriptions.plans.approve'),
    'Submitter does not have approval permission'
);

$check(
    !$submitter->is_super_admin,
    'Submitter is not a super administrator'
);

// --------------------------------------------------
// 8. Fixture factories using the current schema.
// --------------------------------------------------

$createPlan = static function (
    string $code
) use ($db, $submitter): int {
    return (int) $db->table('sub_plans')->insertGetId([
        'code' => $code,
        'name' => 'Approval HTTP Test Plan',
        'description' => 'Isolated HTTP authorization fixture',
        'status' => 'draft',
        'active_version_id' => null,
        'revision' => 1,
        'request_key' => null,
        'created_by' => $submitter->id,
        'updated_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
};

$createVersion = static function (
    int $planId,
    int $creatorId,
    string $status = 'draft',
    array $overrides = []
) use ($db): int {
    $attributes = [
        'plan_id' => $planId,
        'version_no' => 1,
        'status' => $status,
        'price' => '150000.00',
        'currency' => 'VND',
        'billing_cycle' => 'month',
        'effective_from' => '2026-12-27',
        'effective_to' => null,
        'renewal_policy' => null,
        'pause_policy' => null,
        'revision' => 1,
        'request_key' => null,
        'created_by' => $creatorId,
        'published_at' => null,
        'approved_by' => null,
        'approved_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    $attributes = array_replace($attributes, $overrides);

    return (int) $db->table('sub_plan_versions')
        ->insertGetId($attributes);
};

// --------------------------------------------------
// 9. HTTP request helper.
// --------------------------------------------------

$httpKernel = $app->make(
    \Illuminate\Contracts\Http\Kernel::class
);

$sendRequest = static function (
    \App\Models\User $user,
    string $uri,
    array $payload
) use ($httpKernel): array {
    \Illuminate\Support\Facades\Auth::forgetGuards();

    \Illuminate\Support\Facades\Auth::guard('web')
        ->setUser($user);

    $request = \Illuminate\Http\Request::create(
        $uri,
        'POST',
        $payload,
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]
    );

    $response = $httpKernel->handle($request);

    $status = $response->getStatusCode();
    $content = $response->getContent();

    $httpKernel->terminate($request, $response);

    return [
        'status' => $status,
        'body' => $content,
        'json' => json_decode($content, true),
    ];
};

echo PHP_EOL;
echo "=== APPROVAL HTTP AUTHORIZATION TEST ===" . PHP_EOL;
echo "Database: isolated SQLite in-memory" . PHP_EOL;
echo "Routes: actual Laravel HTTP Kernel" . PHP_EOL;
echo PHP_EOL;

// --------------------------------------------------
// 10. User without approval permission receives 403.
// --------------------------------------------------

$forbiddenPlanId = $createPlan('HTTP-FORBIDDEN-APPROVE');
$forbiddenVersionId = $createVersion(
    $forbiddenPlanId,
    (int) $submitter->id,
    'pending_approval'
);

$beforeForbiddenVersion = $db->table('sub_plan_versions')
    ->where('id', $forbiddenVersionId)
    ->first();

$beforeForbiddenPlan = $db->table('sub_plans')
    ->where('id', $forbiddenPlanId)
    ->first();

$beforeForbiddenHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $forbiddenVersionId)
    ->count();

$forbiddenApprove = $sendRequest(
    $moduleOnlyUser,
    "/modules/subscriptions/api/plans/{$forbiddenPlanId}/versions/{$forbiddenVersionId}/approve",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-forbidden-approve',
    ]
);

echo "Unauthorized Approve HTTP status: "
    . $forbiddenApprove['status'] . PHP_EOL;

$check(
    $forbiddenApprove['status'] === 403,
    'User without approval permission receives HTTP 403'
);

// Verify that protected data did not change.
$afterForbiddenVersion = $db->table('sub_plan_versions')
    ->where('id', $forbiddenVersionId)
    ->first();

$afterForbiddenPlan = $db->table('sub_plans')
    ->where('id', $forbiddenPlanId)
    ->first();

$afterForbiddenHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $forbiddenVersionId)
    ->count();

$check(
    $afterForbiddenVersion->status === $beforeForbiddenVersion->status
    && (int) $afterForbiddenVersion->revision === (int) $beforeForbiddenVersion->revision,
    'Forbidden Approve does not change Version status or revision'
);

$check(
    $afterForbiddenVersion->approved_by === $beforeForbiddenVersion->approved_by
    && $afterForbiddenVersion->approved_at === $beforeForbiddenVersion->approved_at,
    'Forbidden Approve does not change approval metadata'
);

$check(
    $afterForbiddenPlan->active_version_id === $beforeForbiddenPlan->active_version_id
    && (int) $afterForbiddenPlan->revision === (int) $beforeForbiddenPlan->revision,
    'Forbidden Approve does not change Plan data'
);

$check(
    $afterForbiddenHistory === $beforeForbiddenHistory,
    'Forbidden Approve does not create approval history'
);

// --------------------------------------------------
// 11. User without management permission receives 403.
// --------------------------------------------------

$forbiddenSubmitPlanId = $createPlan('HTTP-FORBIDDEN-SUBMIT');
$forbiddenSubmitVersionId = $createVersion(
    $forbiddenSubmitPlanId,
    (int) $submitter->id,
    'draft'
);

$beforeForbiddenSubmitHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $forbiddenSubmitVersionId)
    ->count();

$forbiddenSubmit = $sendRequest(
    $moduleOnlyUser,
    "/modules/subscriptions/api/plans/{$forbiddenSubmitPlanId}/versions/{$forbiddenSubmitVersionId}/submit",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-forbidden-submit',
    ]
);

echo "Unauthorized Submit HTTP status: "
    . $forbiddenSubmit['status'] . PHP_EOL;

$check(
    $forbiddenSubmit['status'] === 403,
    'User without management permission receives HTTP 403 on Submit'
);

$afterForbiddenSubmitVersion = $db->table('sub_plan_versions')
    ->where('id', $forbiddenSubmitVersionId)
    ->first();

$afterForbiddenSubmitHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $forbiddenSubmitVersionId)
    ->count();

$check(
    $afterForbiddenSubmitVersion->status === 'draft'
    && (int) $afterForbiddenSubmitVersion->revision === 1,
    'Forbidden Submit does not change Version status or revision'
);

$check(
    $afterForbiddenSubmitHistory === $beforeForbiddenSubmitHistory,
    'Forbidden Submit does not create approval history'
);

// --------------------------------------------------
// 12. Authorized Approve through the actual HTTP route.
// --------------------------------------------------

$workflowPlanId = $createPlan('HTTP-AUTHORIZED-WORKFLOW');
$workflowVersionId = $createVersion(
    $workflowPlanId,
    (int) $submitter->id,
    'pending_approval'
);

$approveResponse = $sendRequest(
    $approver,
    "/modules/subscriptions/api/plans/{$workflowPlanId}/versions/{$workflowVersionId}/approve",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-authorized-approve',
        'reason' => 'Approved by authorized test user.',
    ]
);

echo "Authorized Approve HTTP status: "
    . $approveResponse['status'] . PHP_EOL;

$check(
    $approveResponse['status'] === 200,
    'Authorized Approve request returns HTTP 200'
);

$check(
    is_array($approveResponse['json'])
    && ($approveResponse['json']['approval']['action'] ?? null) === 'approve',
    'Approve response contains the correct approval action'
);

$approvedVersion = $db->table('sub_plan_versions')
    ->where('id', $workflowVersionId)
    ->first();

$approveHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-authorized-approve')
    ->first();

$check(
    $approvedVersion->status === 'approved',
    'HTTP Approve changes Version status to approved'
);

$check(
    (int) $approvedVersion->revision === 2,
    'HTTP Approve increments Version revision'
);

$check(
    (int) $approvedVersion->approved_by === (int) $approver->id,
    'HTTP Approve records the correct approver'
);

$check(
    $approvedVersion->approved_at !== null,
    'HTTP Approve records approved_at'
);

$check(
    $approveHistory !== null
    && $approveHistory->action === 'approve'
    && $approveHistory->from_status === 'pending_approval'
    && $approveHistory->to_status === 'approved'
    && (int) $approveHistory->acted_by === (int) $approver->id,
    'HTTP Approve creates correct history with acted_by'
);

// --------------------------------------------------
// 13. Authorized Publish through the actual HTTP route.
// --------------------------------------------------

$publishResponse = $sendRequest(
    $approver,
    "/modules/subscriptions/api/plans/{$workflowPlanId}/versions/{$workflowVersionId}/publish",
    [
        'expected_revision' => 2,
        'idempotency_key' => 'http-authorized-publish',
        'reason' => 'Published by authorized test user.',
    ]
);

echo "Authorized Publish HTTP status: "
    . $publishResponse['status'] . PHP_EOL;

$check(
    $publishResponse['status'] === 200,
    'Authorized Publish request returns HTTP 200'
);

$check(
    is_array($publishResponse['json'])
    && ($publishResponse['json']['approval']['action'] ?? null) === 'publish',
    'Publish response contains the correct approval action'
);

$publishedVersion = $db->table('sub_plan_versions')
    ->where('id', $workflowVersionId)
    ->first();

$publishedPlan = $db->table('sub_plans')
    ->where('id', $workflowPlanId)
    ->first();

$publishHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-authorized-publish')
    ->first();

$check(
    $publishedVersion->status === 'published',
    'HTTP Publish changes Version status to published'
);

$check(
    (int) $publishedVersion->revision === 3,
    'HTTP Publish increments Version revision'
);

$check(
    $publishedVersion->published_at !== null,
    'HTTP Publish records published_at'
);

$check(
    (int) $publishedPlan->active_version_id === $workflowVersionId,
    'HTTP Publish updates Plan active_version_id'
);

$check(
    $publishedPlan->status === 'active'
    && (int) $publishedPlan->revision === 2,
    'HTTP Publish activates Plan and increments Plan revision'
);

$check(
    (int) $publishedPlan->updated_by === (int) $approver->id,
    'HTTP Publish records Plan updated_by'
);

$check(
    (int) $publishedVersion->approved_by === (int) $approver->id
    && $publishedVersion->approved_at !== null,
    'Approval metadata remains available after Publish'
);

$check(
    $publishHistory !== null
    && $publishHistory->action === 'publish'
    && $publishHistory->from_status === 'approved'
    && $publishHistory->to_status === 'published'
    && (int) $publishHistory->acted_by === (int) $approver->id,
    'HTTP Publish creates correct history with acted_by'
);

// --------------------------------------------------
// 14. Publish before approval must be rejected.
// --------------------------------------------------

$blockedPlanId = $createPlan('HTTP-PUBLISH-BEFORE-APPROVAL');
$blockedVersionId = $createVersion(
    $blockedPlanId,
    (int) $submitter->id,
    'pending_approval'
);

$beforeBlockedVersion = $db->table('sub_plan_versions')
    ->where('id', $blockedVersionId)
    ->first();

$beforeBlockedPlan = $db->table('sub_plans')
    ->where('id', $blockedPlanId)
    ->first();

$beforeBlockedHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $blockedVersionId)
    ->count();

$blockedResponse = $sendRequest(
    $approver,
    "/modules/subscriptions/api/plans/{$blockedPlanId}/versions/{$blockedVersionId}/publish",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-publish-before-approval',
    ]
);

echo "Publish before approval HTTP status: "
    . $blockedResponse['status'] . PHP_EOL;

$check(
    $blockedResponse['status'] === 409,
    'Publish before approval returns HTTP 409'
);

$afterBlockedVersion = $db->table('sub_plan_versions')
    ->where('id', $blockedVersionId)
    ->first();

$afterBlockedPlan = $db->table('sub_plans')
    ->where('id', $blockedPlanId)
    ->first();

$afterBlockedHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $blockedVersionId)
    ->count();

$check(
    $afterBlockedVersion->status === $beforeBlockedVersion->status
    && (int) $afterBlockedVersion->revision === (int) $beforeBlockedVersion->revision,
    'Blocked Publish does not change Version status or revision'
);

$check(
    $afterBlockedVersion->approved_by === null
    && $afterBlockedVersion->approved_at === null,
    'Blocked Publish does not create approval metadata'
);

$check(
    $afterBlockedPlan->status === $beforeBlockedPlan->status
    && $afterBlockedPlan->active_version_id === $beforeBlockedPlan->active_version_id
    && (int) $afterBlockedPlan->revision === (int) $beforeBlockedPlan->revision,
    'Blocked Publish does not change Plan data'
);

$check(
    $afterBlockedHistory === $beforeBlockedHistory,
    'Blocked Publish does not create approval history'
);

// --------------------------------------------------
// 15. Authorized Submit through the actual HTTP route.
// --------------------------------------------------

$submitPlanId = $createPlan('HTTP-AUTHORIZED-SUBMIT');
$submitVersionId = $createVersion(
    $submitPlanId,
    (int) $submitter->id,
    'draft'
);

$submitResponse = $sendRequest(
    $submitter,
    "/modules/subscriptions/api/plans/{$submitPlanId}/versions/{$submitVersionId}/submit",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-authorized-submit',
    ]
);

echo "Authorized Submit HTTP status: "
    . $submitResponse['status'] . PHP_EOL;

$check(
    $submitResponse['status'] === 200,
    'Authorized Submit request returns HTTP 200'
);

$check(
    is_array($submitResponse['json'])
    && ($submitResponse['json']['approval']['action'] ?? null) === 'submit',
    'Submit response contains the correct approval action'
);

$submittedVersion = $db->table('sub_plan_versions')
    ->where('id', $submitVersionId)
    ->first();

$submitHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-authorized-submit')
    ->first();

$check(
    $submittedVersion->status === 'pending_approval'
    && (int) $submittedVersion->revision === 2,
    'Authorized Submit changes Draft to PendingApproval'
);

$check(
    $submitHistory !== null
    && $submitHistory->action === 'submit'
    && $submitHistory->from_status === 'draft'
    && $submitHistory->to_status === 'pending_approval'
    && (int) $submitHistory->acted_by === (int) $submitter->id,
    'Authorized Submit creates correct history with acted_by'
);

$check(
    $db->table('sub_audits')
        ->where('entity_type', 'sub_plan_versions')
        ->where('entity_id', $submitVersionId)
        ->where('action', 'submit')
        ->exists(),
    'Authorized Submit creates Version audit'
);

// --------------------------------------------------
// 16. Submit must reject incomplete billing information.
// --------------------------------------------------

$invalidPlanId = $createPlan('HTTP-SUBMIT-MISSING-PRICE');
$invalidVersionId = $createVersion(
    $invalidPlanId,
    (int) $submitter->id,
    'draft',
    ['price' => null]
);

$beforeInvalidVersion = $db->table('sub_plan_versions')
    ->where('id', $invalidVersionId)
    ->first();

$beforeInvalidHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $invalidVersionId)
    ->count();

$invalidSubmitResponse = $sendRequest(
    $submitter,
    "/modules/subscriptions/api/plans/{$invalidPlanId}/versions/{$invalidVersionId}/submit",
    [
        'expected_revision' => 1,
        'idempotency_key' => 'http-submit-missing-price',
    ]
);

echo "Submit missing price HTTP status: "
    . $invalidSubmitResponse['status'] . PHP_EOL;

$check(
    $invalidSubmitResponse['status'] === 422,
    'Submit without required price returns HTTP 422'
);

$afterInvalidVersion = $db->table('sub_plan_versions')
    ->where('id', $invalidVersionId)
    ->first();

$afterInvalidHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $invalidVersionId)
    ->count();

$check(
    $afterInvalidVersion->status === 'draft'
    && (int) $afterInvalidVersion->revision === 1,
    'Rejected Submit keeps Version in Draft with unchanged revision'
);

$check(
    $afterInvalidVersion->approved_by === null
    && $afterInvalidVersion->approved_at === null,
    'Rejected Submit does not create approval metadata'
);

$check(
    $afterInvalidHistory === $beforeInvalidHistory,
    'Rejected Submit does not create approval history'
);

$check(
    !$db->table('sub_audits')
        ->where('entity_type', 'sub_plan_versions')
        ->where('entity_id', $invalidVersionId)
        ->exists(),
    'Rejected Submit does not create Version audit'
);

// --------------------------------------------------
// Summary.
// --------------------------------------------------

echo PHP_EOL;
echo "=== AUTHORIZATION TEST SUMMARY ===" . PHP_EOL;
echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total: " . ($passed + $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);