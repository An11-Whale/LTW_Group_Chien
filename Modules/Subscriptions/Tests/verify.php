<?php

require dirname(__DIR__, 3) . '/vendor/autoload.php';

use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Services\ApprovalStateMachine;

$machine = new ApprovalStateMachine();

$expectedTransitions = [
    'Draft:Submit' => 'PendingApproval',
    'PendingApproval:Approve' => 'Approved',
    'PendingApproval:Reject' => 'Rejected',
    'Approved:Publish' => 'Published',
];

$passed = 0;
$failed = 0;

$record = function (bool $success, string $message) use (&$passed, &$failed): void {
    if ($success) {
        $passed++;
        return;
    }

    $failed++;
    echo "FAIL: {$message}" . PHP_EOL;
};

// Test 1: State Machine xử lý mọi tổ hợp Status và Action.
foreach (PlanVersionStatus::cases() as $status) {
    foreach (ApprovalAction::cases() as $action) {
        $key = $status->name . ':' . $action->name;
        $expected = $expectedTransitions[$key] ?? null;

        try {
            $actual = $machine->transition($status, $action);

            if ($expected === null) {
                $record(false, "{$key} phải bị từ chối nhưng lại chuyển sang {$actual->name}");
            } else {
                $record(
                    $actual->name === $expected,
                    "{$key}: mong đợi {$expected}, nhận được {$actual->name}"
                );
            }
        } catch (DomainException $exception) {
            $record(
                $expected === null,
                "{$key} đáng lẽ chuyển sang {$expected} nhưng bị từ chối"
            );
        } catch (Throwable $exception) {
            $record(false, "{$key} phát sinh lỗi ngoài dự kiến: " . $exception->getMessage());
        }
    }
}

// Test 2: Kiểm tra ma trận chuyển trạng thái của PlanVersionStatus.
$allowedStatusTransitions = [
    'Draft:PendingApproval',
    'PendingApproval:Approved',
    'PendingApproval:Rejected',
    'Approved:Published',
];

foreach (PlanVersionStatus::cases() as $from) {
    foreach (PlanVersionStatus::cases() as $to) {
        $key = $from->name . ':' . $to->name;
        $expected = in_array($key, $allowedStatusTransitions, true);

        try {
            $actual = $from->canTransitionTo($to);

            $record(
                $actual === $expected,
                "{$key}: kết quả canTransitionTo() không đúng mong đợi"
            );
        } catch (Throwable $exception) {
            $record(false, "{$key} phát sinh lỗi: " . $exception->getMessage());
        }
    }
}

echo PHP_EOL;
echo "Approval State Machine Test" . PHP_EOL;
echo "Passed: {$passed}" . PHP_EOL;
echo "Failed: {$failed}" . PHP_EOL;
echo "Total: " . ($passed + $failed) . PHP_EOL;

exit($failed === 0 ? 0 : 1);