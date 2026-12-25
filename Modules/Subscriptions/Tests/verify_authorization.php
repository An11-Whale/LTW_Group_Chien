<?php

// Force the isolated HTTP test to run in testing environment.
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

putenv('CACHE_STORE=array');
$_ENV['CACHE_STORE'] = 'array';
$_SERVER['CACHE_STORE'] = 'array';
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

    // Laravel cache.
    'cache.default' => 'array',

    // Spatie Permission cache.
    'permission.cache.store' => 'array',
]);

// Reset cached services so Spatie uses the in-memory cache.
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
// 1. Run actual User and Permission migrations.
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
// 2. Create isolated Plan fixture.
// --------------------------------------------------

$schema->create('sub_plans', function (
    \Illuminate\Database\Schema\Blueprint $table
): void {
    $table->id();
    $table->string('code')->unique();
    $table->unsignedBigInteger('active_version_id')->nullable();
    $table->unsignedInteger('revision')->default(1);
    $table->timestamps();
});

// --------------------------------------------------
// 3. Create isolated Version fixture.
// --------------------------------------------------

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

    // Approval metadata fixture.
    // This does not execute or settle ownership of migration B.
    $table->unsignedBigInteger('approved_by')->nullable();
    $table->timestamp('approved_at')->nullable();

    $table->timestamps();

    $table->unique(['plan_id', 'version_no']);
    $table->unique(['plan_id', 'idempotency_key']);

    $table->foreign(
        'approved_by',
        'sub_pv_approved_by_fk'
    )
        ->references('id')
        ->on('users')
        ->restrictOnDelete();
});

// --------------------------------------------------
// 4. Run actual Member 3 Approval history migration.
// --------------------------------------------------

$approvalMigrationPath = $projectRoot
    . '/Modules/Subscriptions/Database/Migrations/2026_12_24_193141_create_sub_plan_approvals_table.php';

$approvalMigration = require $approvalMigrationPath;
$approvalMigration->up();

// --------------------------------------------------
// 5. Create a non-super-admin test user.
// --------------------------------------------------

$user = \App\Models\User::query()->create([
    'name' => 'Approval Authorization Test',
    'email' => 'approval-auth-test@example.test',
    'password' => 'temporary-test-password',
    'is_super_admin' => false,
]);

// Create the two permissions used by this test.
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

// Grant module access only.
// Deliberately do NOT grant approval permission.
$user->givePermissionTo($modulePermission);

app(\Spatie\Permission\PermissionRegistrar::class)
    ->forgetCachedPermissions();

$user = $user->fresh();

// --------------------------------------------------
// 6. Verify the test user's permission setup.
// --------------------------------------------------

$passed = 0;
$failed = 0;

$check = static function (
    bool $condition,
    string $message
) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$message}\n";
        return;
    }

    $failed++;
    echo "[FAIL] {$message}\n";
};

$check(
    $user->can('access Subscriptions'),
    'Test user has access to Subscriptions module'
);

$check(
    !$user->can('subscriptions.plans.approve'),
    'Test user does not have approval permission'
);

$check(
    !$user->is_super_admin,
    'Test user is not a super administrator'
);

// --------------------------------------------------
// 7. Create a pending approval version.
// --------------------------------------------------

$planId = (int) $db->table('sub_plans')->insertGetId([
    'code' => 'HTTP-403-TEST',
    'active_version_id' => null,
    'revision' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

$versionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => $planId,
    'version_no' => 1,
    'status' => 'pending_approval',

    'price' => '100000.00',
    'currency' => 'VND',
    'billing_cycle' => 'monthly',

    'effective_from' => now()->toDateTimeString(),
    'effective_to' => null,

    'revision' => 2,
    'idempotency_key' => hash('sha256', 'http-403-fixture'),
    'request_hash' => hash('sha256', 'http-403-payload'),

    'created_by' => $user->id,
    'updated_by' => null,

    'approved_by' => null,
    'approved_at' => null,

    'created_at' => now(),
    'updated_at' => now(),
]);

$beforeVersion = $db->table('sub_plan_versions')
    ->where('id', $versionId)
    ->first();

$beforePlan = $db->table('sub_plans')
    ->where('id', $planId)
    ->first();

$beforeHistoryCount = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $versionId)
    ->count();

// --------------------------------------------------
// 8. Authenticate the test user and send real HTTP request.
// --------------------------------------------------

\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($user);

$request = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$planId}/versions/{$versionId}/approve",
    'POST',
    [
        'revision' => 2,
        'idempotency_key' => 'http-403-approval-test',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$httpKernel = $app->make(
    \Illuminate\Contracts\Http\Kernel::class
);

$response = $httpKernel->handle($request);

$httpStatus = $response->getStatusCode();

$httpKernel->terminate($request, $response);

echo "\nHTTP response status: {$httpStatus}\n";

$check(
    $httpStatus === 403,
    'Approve request is rejected with HTTP 403'
);

// --------------------------------------------------
// 9. Verify that protected data did not change.
// --------------------------------------------------

$afterVersion = $db->table('sub_plan_versions')
    ->where('id', $versionId)
    ->first();

$afterPlan = $db->table('sub_plans')
    ->where('id', $planId)
    ->first();

$afterHistoryCount = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $versionId)
    ->count();

$check(
    $afterVersion->status === $beforeVersion->status
    && (int) $afterVersion->revision === (int) $beforeVersion->revision,
    'Version status and revision remain unchanged'
);

$check(
    $afterVersion->approved_by === $beforeVersion->approved_by
    && $afterVersion->approved_at === $beforeVersion->approved_at,
    'Approval metadata remains unchanged'
);

$check(
    $afterPlan->active_version_id === $beforePlan->active_version_id
    && (int) $afterPlan->revision === (int) $beforePlan->revision,
    'Plan active version and revision remain unchanged'
);

$check(
    $afterHistoryCount === $beforeHistoryCount,
    'No approval history was created'
);

// --------------------------------------------------
// 10. Test authorized Approve and Publish.
// --------------------------------------------------

// Create a separate user with approval permission.
// This user exists only in the isolated SQLite test.
$approver = \App\Models\User::query()->create([
    'name' => 'Authorized Approval Test',
    'email' => 'authorized-approval-test@example.test',
    'password' => 'temporary-test-password',
    'is_super_admin' => false,
]);

// Grant module access and approval permission.
$approver->givePermissionTo($modulePermission);
$approver->givePermissionTo($approvePermission);

// Refresh Spatie's permission cache.
app(\Spatie\Permission\PermissionRegistrar::class)
    ->forgetCachedPermissions();

$approver = $approver->fresh();

// Verify the test account's permissions.
$check(
    $approver->can('access Subscriptions'),
    'Authorized user has access to Subscriptions'
);

$check(
    $approver->can('subscriptions.plans.approve'),
    'Authorized user has approval permission'
);

$check(
    !$approver->is_super_admin,
    'Authorized user is not a super administrator'
);

// --------------------------------------------------
// 10.1. Approve through the actual HTTP route.
// --------------------------------------------------

\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($approver);

$approveRequest = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$planId}/versions/{$versionId}/approve",
    'POST',
    [
        'revision' => 2,
        'idempotency_key' => 'http-approve-success-test',
        'reason' => 'Approved by authorized test user.',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$approveResponse = $httpKernel->handle($approveRequest);

$approveStatus = $approveResponse->getStatusCode();

$httpKernel->terminate(
    $approveRequest,
    $approveResponse
);

echo "\nApprove HTTP status: {$approveStatus}\n";

$check(
    $approveStatus === 200,
    'Authorized Approve request returns HTTP 200'
);

$approveJson = json_decode(
    $approveResponse->getContent(),
    true
);

$check(
    is_array($approveJson)
    && ($approveJson['data']['action'] ?? null) === 'approve',
    'Approve response contains the correct action'
);

// Verify the version after approval.
$approvedVersion = $db->table('sub_plan_versions')
    ->where('id', $versionId)
    ->first();

$approveHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-approve-success-test')
    ->first();

$check(
    $approvedVersion->status === 'approved',
    'HTTP Approve changes version status to approved'
);

$check(
    (int) $approvedVersion->revision === 3,
    'HTTP Approve increments version revision'
);

$check(
    (int) $approvedVersion->approved_by === (int) $approver->id,
    'HTTP Approve records the correct approver'
);

$check(
    $approvedVersion->approved_at !== null,
    'HTTP Approve records approval timestamp'
);

$check(
    $approveHistory !== null
    && $approveHistory->action === 'approve'
    && $approveHistory->from_status === 'pending_approval'
    && $approveHistory->to_status === 'approved'
    && (int) $approveHistory->actor_id === (int) $approver->id,
    'HTTP Approve creates the correct history record'
);

// --------------------------------------------------
// 10.2. Publish through the actual HTTP route.
// --------------------------------------------------

\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($approver);

$publishRequest = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$planId}/versions/{$versionId}/publish",
    'POST',
    [
        'revision' => 3,
        'idempotency_key' => 'http-publish-success-test',
        'reason' => 'Published by authorized test user.',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$publishResponse = $httpKernel->handle($publishRequest);

$publishStatus = $publishResponse->getStatusCode();

$httpKernel->terminate(
    $publishRequest,
    $publishResponse
);

echo "\nPublish HTTP status: {$publishStatus}\n";

$check(
    $publishStatus === 200,
    'Authorized Publish request returns HTTP 200'
);

$publishJson = json_decode(
    $publishResponse->getContent(),
    true
);

$check(
    is_array($publishJson)
    && ($publishJson['data']['action'] ?? null) === 'publish',
    'Publish response contains the correct action'
);

// Verify published version.
$publishedVersion = $db->table('sub_plan_versions')
    ->where('id', $versionId)
    ->first();

$publishedPlan = $db->table('sub_plans')
    ->where('id', $planId)
    ->first();

$publishHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-publish-success-test')
    ->first();

$check(
    $publishedVersion->status === 'published',
    'HTTP Publish changes version status to published'
);

$check(
    (int) $publishedVersion->revision === 4,
    'HTTP Publish increments version revision'
);

$check(
    (int) $publishedPlan->active_version_id === $versionId,
    'HTTP Publish updates plan active_version_id'
);

$check(
    (int) $publishedPlan->revision === 2,
    'HTTP Publish increments plan revision'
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
    && (int) $publishHistory->actor_id === (int) $approver->id,
    'HTTP Publish creates the correct history record'
);

// --------------------------------------------------
// 10.3. Publish must be blocked before approval.
// --------------------------------------------------

$blockedPlanId = (int) $db->table('sub_plans')->insertGetId([
    'code' => 'HTTP-PRE-PUBLISH-TEST',
    'active_version_id' => null,
    'revision' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

$blockedVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => $blockedPlanId,
    'version_no' => 1,
    'status' => 'pending_approval',
    'price' => '100000.00',
    'currency' => 'VND',
    'billing_cycle' => 'monthly',
    'effective_from' => now()->toDateTimeString(),
    'effective_to' => null,
    'revision' => 1,
    'idempotency_key' => hash('sha256', 'pre-publish-fixture'),
    'request_hash' => hash('sha256', 'pre-publish-payload'),
    'created_by' => $approver->id,
    'updated_by' => null,
    'approved_by' => null,
    'approved_at' => null,
    'created_at' => now(),
    'updated_at' => now(),
]);

$beforeBlockedVersion = $db->table('sub_plan_versions')
    ->where('id', $blockedVersionId)
    ->first();

$beforeBlockedPlan = $db->table('sub_plans')
    ->where('id', $blockedPlanId)
    ->first();

$beforeBlockedHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $blockedVersionId)
    ->count();

// Authorized user attempts to publish an unapproved version.
\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($approver);

$blockedPublishRequest = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$blockedPlanId}/versions/{$blockedVersionId}/publish",
    'POST',
    [
        'revision' => 1,
        'idempotency_key' => 'http-publish-before-approval-test',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$blockedPublishResponse = $httpKernel->handle(
    $blockedPublishRequest
);

$blockedPublishStatus = $blockedPublishResponse->getStatusCode();

$httpKernel->terminate(
    $blockedPublishRequest,
    $blockedPublishResponse
);

echo "\nPublish before approval HTTP status: {$blockedPublishStatus}\n";

$check(
    $blockedPublishStatus === 409,
    'Publish before approval is rejected with HTTP 409'
);

// Verify that the version remains unchanged.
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
    && (int) $afterBlockedVersion->revision === 1,
    'Blocked Publish does not change version status or revision'
);

$check(
    $afterBlockedVersion->approved_by === null
    && $afterBlockedVersion->approved_at === null,
    'Blocked Publish does not create approval metadata'
);

$check(
    $afterBlockedPlan->active_version_id === $beforeBlockedPlan->active_version_id
    && (int) $afterBlockedPlan->revision === 1,
    'Blocked Publish does not change plan active version or revision'
);

$check(
    $afterBlockedHistory === $beforeBlockedHistory,
    'Blocked Publish does not create approval history'
);

// --------------------------------------------------
// 10.4. Test authorized Submit.
// --------------------------------------------------

// Create a non-super-admin employee with manage permission.
$submitter = \App\Models\User::query()->create([
    'name' => 'Authorized Submit Test',
    'email' => 'authorized-submit-test@example.test',
    'password' => 'temporary-test-password',
    'is_super_admin' => false,
]);

$submitter->givePermissionTo($modulePermission);
$submitter->givePermissionTo($managePermission);

app(\Spatie\Permission\PermissionRegistrar::class)
    ->forgetCachedPermissions();

$submitter = $submitter->fresh();

$check(
    $submitter->can('access Subscriptions'),
    'Submitter has access to Subscriptions'
);

$check(
    $submitter->can('subscriptions.plans.manage'),
    'Submitter has plan management permission'
);

$check(
    !$submitter->can('subscriptions.plans.approve'),
    'Submitter does not have approval permission'
);

// Create a Plan for valid Submit.
$submitPlanId = (int) $db->table('sub_plans')->insertGetId([
    'code' => 'HTTP-SUBMIT-VALID',
    'active_version_id' => null,
    'revision' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

// Create a complete Draft version.
$submitVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => $submitPlanId,
    'version_no' => 1,
    'status' => 'draft',
    'price' => '150000.00',
    'currency' => 'VND',
    'billing_cycle' => 'monthly',
    'effective_from' => now()->toDateTimeString(),
    'effective_to' => null,
    'revision' => 1,
    'idempotency_key' => hash('sha256', 'http-submit-valid-fixture'),
    'request_hash' => hash('sha256', 'http-submit-valid-payload'),
    'created_by' => $submitter->id,
    'updated_by' => null,
    'approved_by' => null,
    'approved_at' => null,
    'created_at' => now(),
    'updated_at' => now(),
]);

// Authenticate the Submitter.
\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($submitter);

// Submit through the actual HTTP route.
$submitRequest = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$submitPlanId}/versions/{$submitVersionId}/submit",
    'POST',
    [
        'revision' => 1,
        'idempotency_key' => 'http-submit-valid-test',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$submitResponse = $httpKernel->handle($submitRequest);

$submitStatus = $submitResponse->getStatusCode();

$httpKernel->terminate($submitRequest, $submitResponse);

echo "\nSubmit HTTP status: {$submitStatus}\n";

$check(
    $submitStatus === 200,
    'Valid Submit request returns HTTP 200'
);

$submitJson = json_decode(
    $submitResponse->getContent(),
    true
);

$check(
    is_array($submitJson)
    && ($submitJson['data']['action'] ?? null) === 'submit',
    'Submit response contains the correct action'
);

// Verify successful Submit.
$submittedVersion = $db->table('sub_plan_versions')
    ->where('id', $submitVersionId)
    ->first();

$submitHistory = $db->table('sub_plan_approvals')
    ->where('idempotency_key', 'http-submit-valid-test')
    ->first();

$check(
    $submittedVersion->status === 'pending_approval'
    && (int) $submittedVersion->revision === 2,
    'Valid Submit changes draft to pending_approval'
);

$check(
    (int) $submittedVersion->updated_by === (int) $submitter->id,
    'Valid Submit records the submitting user'
);

$check(
    $submitHistory !== null
    && $submitHistory->action === 'submit'
    && $submitHistory->from_status === 'draft'
    && $submitHistory->to_status === 'pending_approval'
    && (int) $submitHistory->actor_id === (int) $submitter->id,
    'Valid Submit creates the correct approval history'
);

// --------------------------------------------------
// 10.5. Submit must fail when billing information is missing.
// --------------------------------------------------

$invalidPlanId = (int) $db->table('sub_plans')->insertGetId([
    'code' => 'HTTP-SUBMIT-MISSING-PRICE',
    'active_version_id' => null,
    'revision' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

// This Draft intentionally has no price.
$invalidVersionId = (int) $db->table('sub_plan_versions')->insertGetId([
    'plan_id' => $invalidPlanId,
    'version_no' => 1,
    'status' => 'draft',
    'price' => null,
    'currency' => 'VND',
    'billing_cycle' => 'monthly',
    'effective_from' => now()->toDateTimeString(),
    'effective_to' => null,
    'revision' => 1,
    'idempotency_key' => hash('sha256', 'http-submit-invalid-fixture'),
    'request_hash' => hash('sha256', 'http-submit-invalid-payload'),
    'created_by' => $submitter->id,
    'updated_by' => null,
    'approved_by' => null,
    'approved_at' => null,
    'created_at' => now(),
    'updated_at' => now(),
]);

$beforeInvalidVersion = $db->table('sub_plan_versions')
    ->where('id', $invalidVersionId)
    ->first();

$beforeInvalidHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $invalidVersionId)
    ->count();

// Submit the incomplete Draft.
\Illuminate\Support\Facades\Auth::forgetGuards();

\Illuminate\Support\Facades\Auth::guard('web')
    ->setUser($submitter);

$invalidSubmitRequest = \Illuminate\Http\Request::create(
    "/modules/subscriptions/plans/{$invalidPlanId}/versions/{$invalidVersionId}/submit",
    'POST',
    [
        'revision' => 1,
        'idempotency_key' => 'http-submit-missing-price-test',
    ],
    [],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]
);

$invalidSubmitResponse = $httpKernel->handle($invalidSubmitRequest);

$invalidSubmitStatus = $invalidSubmitResponse->getStatusCode();

$httpKernel->terminate(
    $invalidSubmitRequest,
    $invalidSubmitResponse
);

echo "\nSubmit missing price HTTP status: {$invalidSubmitStatus}\n";

$check(
    $invalidSubmitStatus === 422,
    'Submit without required price is rejected with HTTP 422'
);

// Verify that the rejected Submit did not change data.
$afterInvalidVersion = $db->table('sub_plan_versions')
    ->where('id', $invalidVersionId)
    ->first();

$afterInvalidHistory = $db->table('sub_plan_approvals')
    ->where('plan_version_id', $invalidVersionId)
    ->count();

$check(
    $afterInvalidVersion->status === 'draft'
    && (int) $afterInvalidVersion->revision === 1,
    'Rejected Submit keeps version in draft with unchanged revision'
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

// --------------------------------------------------
// 10. Summary.
// --------------------------------------------------

echo "\n=== AUTHORIZATION TEST SUMMARY ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    exit(1);
}

echo "HTTP authorization test completed successfully.\n";