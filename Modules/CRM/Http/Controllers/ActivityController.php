<?php

declare(strict_types=1);

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Modules\CRM\Domain\ActivityStatusMachine;
use Modules\CRM\Models\Activity;

/**
 * Controller khung Tuần 1 (G0) cho luồng CRM-MF-04 (Hoạt động chăm sóc & lịch hẹn).
 *
 * Quy tắc cốt lõi CRM-AC-04: không tự động hoàn thành hoạt động khi đến giờ nhắc;
 * cảnh báo xung đột lịch, chống tạo nhắc việc trùng qua `reminder_key`, hỗ trợ chuyển giao có lý do.
 */
class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityStatusMachine $statusMachine,
    ) {}

    /**
     * GET /modules/crm/activities (modules.crm.activities.index)
     * Hiển thị lịch chăm sóc khách hàng theo quyền đội (ẩn `is_private = true` với người ngoài team).
     */
    public function index(Request $request): View|JsonResponse
    {
        $statusFilter = $request->query('status');
        $typeFilter = $request->query('type');
        $schemaReady = Schema::hasTable('crm_activities');

        $activities = collect();
        if ($schemaReady) {
            $query = Activity::query()
                ->with(['assignee:id,name,email', 'delegatedFrom:id,name,email', 'opportunity:id,opportunity_code,title'])
                ->orderBy('due_at');

            if (is_string($statusFilter) && in_array($statusFilter, Activity::STATUSES, true)) {
                $query->where('status', $statusFilter);
            }

            if (is_string($typeFilter) && in_array($typeFilter, Activity::TYPES, true)) {
                $query->where('activity_type', $typeFilter);
            }

            $activities = $query->limit((int) config('crm_options.page_size', 20))->get();
        }

        $summary = [
            'scheduled_count' => $activities->where('status', Activity::STATUS_SCHEDULED)->count(),
            'overdue_count' => $activities->filter(static fn (Activity $item): bool => $item->isOverdue())->count(),
            'completed_count' => $activities->where('status', Activity::STATUS_COMPLETED)->count(),
            'default_timezone' => (string) config('crm_options.default_timezone', 'Asia/Ho_Chi_Minh'),
            'ac04_notice' => 'Hoạt động quá giờ nhắc vẫn ở trạng thái Dự kiến cho đến khi nhân viên ghi kết quả thực tế (CRM-AC-04).',
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'flow' => 'CRM-MF-04',
                'schema_ready' => $schemaReady,
                'summary' => $summary,
                'data' => $activities,
            ]);
        }

        $payload = [
            'activities' => $activities,
            'summary' => $summary,
            'schemaReady' => $schemaReady,
            'statusesMeta' => ActivityStatusMachine::statusesMetadata(),
            'typesMeta' => ActivityStatusMachine::typesMetadata(),
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
        ];

        if (view()->exists('crm::activities.index')) {
            return view('crm::activities.index', $payload);
        }

        return view()->file(dirname(__DIR__, 2).'/Resources/views/activities/index.blade.php', $payload);
    }

    /**
     * POST /modules/crm/activities (modules.crm.activities.store)
     * Khung hợp đồng tạo hoạt động chăm sóc kèm `timezone`, kiểm tra xung đột lịch & `reminder_key`.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'min:1'],
            'opportunity_id' => ['nullable', 'integer', 'min:1'],
            'lead_id' => ['nullable', 'integer', 'min:1'],
            'activity_type' => ['required', 'string', Rule::in(Activity::TYPES)],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['required', 'date'],
            'timezone' => ['nullable', 'timezone:all'],
            'assignee_id' => ['required', 'integer', 'min:1'],
            'is_private' => ['nullable', 'boolean'],
            'reminder_key' => ['nullable', 'string', 'max:100'],
        ]);

        $reminderKey = $validated['reminder_key'] ?? $this->statusMachine->buildReminderKey(
            customerId: (int) $validated['customer_id'],
            opportunityId: isset($validated['opportunity_id']) ? (int) $validated['opportunity_id'] : null,
            activityType: (string) $validated['activity_type'],
            dueAtUtcIso: (string) $validated['due_at'],
            assigneeId: (int) $validated['assignee_id'],
        );

        return response()->json([
            'flow' => 'CRM-MF-04',
            'status' => 'not_implemented_week_1',
            'generated_reminder_key' => $reminderKey,
            'validated_contract' => $validated,
            'message' => 'Route khung Tuần 1 (G0) đã sẵn sàng; logic lưu hoạt động, cảnh báo xung đột lịch và chống tạo lặp sẽ hoàn thiện ở Tuần 2–3.',
        ], 501);
    }

    /**
     * POST /modules/crm/activities/{activity}/complete (modules.crm.activities.complete)
     * Khung hợp đồng ghi kết quả thực tế (outcome) để hoàn thành hoạt động (CRM-AC-04).
     */
    public function complete(Request $request, int $activity): JsonResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'outcome' => ['required', 'string', 'min:3', 'max:2000'],
            'create_next_step' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'flow' => 'CRM-MF-04',
            'status' => 'not_implemented_week_1',
            'activity_id' => $activity,
            'validated_contract' => $validated,
            'message' => 'Route khung Tuần 1 (G0) đã sẵn sàng; logic hoàn thành thủ công kèm outcome sẽ hoàn thiện ở Tuần 2–3.',
        ], 501);
    }

    /**
     * POST /modules/crm/activities/{activity}/delegate (modules.crm.activities.delegate)
     * Khung hợp đồng chuyển giao hoạt động khi người phụ trách nghỉ (bắt buộc `delegation_reason`).
     */
    public function delegate(Request $request, int $activity): JsonResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'assignee_id' => ['required', 'integer', 'min:1'],
            'delegation_reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        return response()->json([
            'flow' => 'CRM-MF-04',
            'status' => 'not_implemented_week_1',
            'activity_id' => $activity,
            'validated_contract' => $validated,
            'message' => 'Route khung Tuần 1 (G0) đã sẵn sàng; logic chuyển giao có ghi nhận lý do sẽ hoàn thiện ở Tuần 2–3.',
        ], 501);
    }
}
