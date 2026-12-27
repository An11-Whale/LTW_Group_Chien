<?php

declare(strict_types=1);

namespace Modules\CRM\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Modules\CRM\Domain\OpportunityStageMachine;
use Modules\CRM\Models\Opportunity;

/**
 * Controller khung Tuần 1 (G0) cho luồng CRM-MF-03 (Pipeline & giai đoạn cơ hội).
 *
 * Nghiệp vụ ghi DB đầy đủ (transaction, optimistic locking, stage log, audit, policy)
 * sẽ được hoàn thiện ở Tuần 2–3 sau khi chốt schema & G0 với TV1/TV2.
 */
class PipelineController extends Controller
{
    public function __construct(
        private readonly OpportunityStageMachine $stageMachine,
    ) {}

    /**
     * GET /modules/crm/opportunities (modules.crm.opportunities.index)
     * Hiển thị giao diện Pipeline (Kanban / Bảng) và tổng giá trị dự kiến (không tính vào doanh thu ghi sổ).
     */
    public function index(Request $request): View|JsonResponse
    {
        $viewMode = $request->query('view', 'kanban') === 'table' ? 'table' : 'kanban';
        $stagesMeta = OpportunityStageMachine::stagesMetadata();
        $schemaReady = Schema::hasTable('crm_opportunities');

        $opportunities = collect();
        if ($schemaReady) {
            $opportunities = Opportunity::query()
                ->with(['owner:id,name,email'])
                ->latest('updated_at')
                ->limit((int) config('crm_options.page_size', 20))
                ->get();
        }

        $grouped = [];
        $stageTotals = [];
        foreach (Opportunity::STAGES as $stage) {
            $items = $opportunities->where('stage', $stage)->values();
            $grouped[$stage] = $items;
            $stageTotals[$stage] = [
                'count' => $items->count(),
                'expected_value' => (float) $items->sum('expected_value'),
            ];
        }

        $summary = [
            'open_count' => $opportunities->whereIn('stage', Opportunity::OPEN_STAGES)->count(),
            'open_expected_value' => (float) $opportunities->whereIn('stage', Opportunity::OPEN_STAGES)->sum('expected_value'),
            'won_expected_value' => (float) $opportunities->where('stage', Opportunity::STAGE_WON)->sum('expected_value'),
            'currency' => (string) config('crm_options.default_currency', 'VND'),
            'revenue_disclaimer' => 'Giá trị pipeline dự kiến không phải doanh thu đã ghi sổ.',
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'flow' => 'CRM-MF-03',
                'schema_ready' => $schemaReady,
                'summary' => $summary,
                'stage_totals' => $stageTotals,
                'data' => $opportunities,
            ]);
        }

        $payload = [
            'viewMode' => $viewMode,
            'stagesMeta' => $stagesMeta,
            'grouped' => $grouped,
            'stageTotals' => $stageTotals,
            'opportunities' => $opportunities,
            'summary' => $summary,
            'schemaReady' => $schemaReady,
            'allowedTransitions' => OpportunityStageMachine::ALLOWED_TRANSITIONS,
        ];

        if (view()->exists('crm::pipeline.index')) {
            return view('crm::pipeline.index', $payload);
        }

        return view()->file(dirname(__DIR__, 2).'/Resources/views/pipeline/index.blade.php', $payload);
    }

    /**
     * PATCH /modules/crm/opportunities/{opportunity}/stage (modules.crm.opportunities.stage)
     * Khung hợp đồng chuyển giai đoạn có kiểm tra `version` (optimistic locking -> 409) & `evidence_reason`.
     */
    public function updateStage(Request $request, int $opportunity): JsonResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'string', Rule::in(Opportunity::STAGES)],
            'version' => ['required', 'integer', 'min:1'],
            'evidence_reason' => ['nullable', 'string', 'max:2000'],
            'expected_value' => ['nullable', 'numeric', 'min:0'],
            'expected_close_date' => ['nullable', 'date'],
            'next_step' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'flow' => 'CRM-MF-03',
            'status' => 'not_implemented_week_1',
            'opportunity_id' => $opportunity,
            'validated_contract' => $validated,
            'allowed_transitions' => OpportunityStageMachine::ALLOWED_TRANSITIONS,
            'message' => 'Route khung Tuần 1 (G0) đã sẵn sàng; logic chuyển giai đoạn transaction + optimistic locking 409 sẽ hoàn thiện ở Tuần 2–3.',
        ], 501);
    }

    /**
     * POST /modules/crm/opportunities/{opportunity}/reopen (modules.crm.opportunities.reopen)
     * Khung hợp đồng mở lại cơ hội đã đóng (giữ lịch sử kết quả cũ, tăng `reopened_count`).
     */
    public function reopen(Request $request, int $opportunity): JsonResponse
    {
        $validated = $request->validate([
            'target_stage' => ['required', 'string', Rule::in(OpportunityStageMachine::REOPEN_TARGET_STAGES)],
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        return response()->json([
            'flow' => 'CRM-MF-03',
            'status' => 'not_implemented_week_1',
            'opportunity_id' => $opportunity,
            'validated_contract' => $validated,
            'message' => 'Route khung Tuần 1 (G0) đã sẵn sàng; logic mở lại cơ hội giữ lịch sử kết quả cũ sẽ hoàn thiện ở Tuần 2–3.',
        ], 501);
    }
}
