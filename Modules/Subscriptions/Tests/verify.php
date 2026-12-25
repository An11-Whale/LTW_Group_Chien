<?php

require dirname(__DIR__, 3) . '/vendor/autoload.php';

use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Services\ApprovalStateMachine;

$machine = new ApprovalStateMachine();

$validCases = [
    [
        'Submit',
        PlanVersionStatus::Draft,
        ApprovalAction::Submit,
        PlanVersionStatus::PendingApproval,
    ],
    [
        'Approve',
        PlanVersionStatus::PendingApproval,
        ApprovalAction::Approve,
        PlanVersionStatus::Approved,
    ],
    [
        'Reject',
        PlanVersionStatus::PendingApproval,
        ApprovalAction::Reject,
        PlanVersionStatus::Rejected,
    ],
    [
        'Publish',
        PlanVersionStatus::Approved,
        ApprovalAction::Publish,
        PlanVersionStatus::Published,
    ],
    [
        'Retire',
        PlanVersionStatus::Published,
        ApprovalAction::Retire,
        PlanVersionStatus::Retired,
    ],
    [
        'Revise',
        PlanVersionStatus::Rejected,
        ApprovalAction::Revise,
        PlanVersionStatus::Draft,
    ],
];

$invalidCases = [
    [
        'Không cho Approve trực tiếp từ Draft',
        PlanVersionStatus::Draft,
        ApprovalAction::Approve,
    ],
    [
        'Không cho Publish khi đang Pending Approval',
        PlanVersionStatus::PendingApproval,
        ApprovalAction::Publish,
    ],
    [
        'Không cho Retire khi chưa Published',
        PlanVersionStatus::Approved,
        ApprovalAction::Retire,
    ],
    [
        'Không cho Revise khi đang Draft',
        PlanVersionStatus::Draft,
        ApprovalAction::Revise,
    ],
    [
        'Không cho Revise khi đang Pending Approval',
        PlanVersionStatus::PendingApproval,
        ApprovalAction::Revise,
    ],
];

$passed = 0;
$failed = 0;

echo "=== APPROVAL STATE MACHINE TEST ===\n\n";

foreach ($validCases as [$name, $from, $action, $expected]) {
    try {
        $actual = $machine->transition($from, $action);

        if ($actual !== $expected) {
            throw new RuntimeException('Trạng thái trả về không đúng.');
        }

        echo "[PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

echo "\n=== INVALID TRANSITION TEST ===\n\n";

foreach ($invalidCases as [$name, $from, $action]) {
    try {
        $machine->transition($from, $action);

        echo "[FAIL] {$name}: Hệ thống đã chấp nhận chuyển trạng thái sai.\n";
        $failed++;
    } catch (\DomainException $e) {
        echo "[PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "[FAIL] {$name}: Lỗi không mong đợi.\n";
        $failed++;
    }
}

echo "\n=== SUMMARY ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed === 0 ? 0 : 1);