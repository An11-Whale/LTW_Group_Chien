<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\CRM\Http\Requests\ConvertLeadRequest;
use Modules\CRM\Http\Requests\ImportLeadsRequest;
use Modules\CRM\Http\Requests\QualifyLeadRequest;
use Modules\CRM\Http\Requests\StoreLeadRequest;
use Modules\CRM\Models\Lead;

class LeadController
{
    public function index(Request $request): View
    {
        $schemaReady = Schema::hasTable('crm_leads');
        $leads = null;
        $summary = [
            'total' => 0,
            'new_count' => 0,
            'needs_review_count' => 0,
            'qualified_count' => 0,
        ];

        if ($schemaReady) {
            $query = Lead::query()->visibleTo($request->user());
            $summary['total'] = (clone $query)->count();
            $summary['new_count'] = (clone $query)->where('status', Lead::STATUS_NEW)->count();
            $summary['needs_review_count'] = (clone $query)
                ->where('duplicate_review_status', Lead::DUPLICATE_NEEDS_REVIEW)
                ->count();
            $summary['qualified_count'] = (clone $query)->where('status', Lead::STATUS_QUALIFIED)->count();
            $leads = $query->latest('id')->paginate(15);
        }

        return view('crm::leads.index', [
            'schemaReady' => $schemaReady,
            'leads' => $leads,
            'summary' => $summary,
            'sources' => Lead::SOURCES,
            'consentStatuses' => Lead::CONSENT_STATUSES,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function show(Request $request, string $lead): View
    {
        $schemaReady = Schema::hasTable('crm_leads');

        if ($schemaReady) {
            $leadModel = Lead::query()->visibleTo($request->user())->findOrFail($lead);
        } else {
            $leadModel = $this->sampleLeadForWireframe($lead);
        }

        return view('crm::leads.show', [
            'schemaReady' => $schemaReady,
            'lead' => $leadModel,
            'missingFields' => $leadModel->missingQualificationFields(),
            'ai01Snapshot' => $leadModel->toAi01Snapshot(),
            'idempotencyKey' => (string) Str::uuid(),
            'latestPrediction' => null,
        ]);
    }

    public function store(StoreLeadRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        return $this->g0StubResponse(
            $request,
            'FormRequest StoreLeadRequest đã kiểm tra whitelist thành công (Tuần 1 G0 skeleton). Luồng lưu Lead & kiểm tra trùng CRM-MF-01 sẽ hoàn thiện ở Tuần 2 (G1).',
            ['validated_keys' => array_keys($validated)]
        );
    }

    public function import(ImportLeadsRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        return $this->g0StubResponse(
            $request,
            'FormRequest ImportLeadsRequest đã kiểm tra whitelist thành công (Tuần 1 G0 skeleton). Luồng import CSV trả dòng lỗi sẽ hoàn thiện ở Tuần 2 (G1).',
            ['validated_keys' => array_keys($validated)]
        );
    }

    public function qualify(QualifyLeadRequest $request, string $lead): RedirectResponse|JsonResponse
    {
        if (Schema::hasTable('crm_leads')) {
            Lead::query()->visibleTo($request->user())->findOrFail($lead);
        }

        $validated = $request->validated();

        return $this->g0StubResponse(
            $request,
            'FormRequest QualifyLeadRequest đã kiểm tra whitelist thành công (Tuần 1 G0 skeleton). Luồng đánh giá CRM-MF-02 sẽ hoàn thiện ở Tuần 2 (G1).',
            ['lead' => $lead, 'decision' => $validated['decision']]
        );
    }

    public function convert(ConvertLeadRequest $request, string $lead): RedirectResponse|JsonResponse
    {
        if (Schema::hasTable('crm_leads')) {
            Lead::query()->visibleTo($request->user())->findOrFail($lead);
        }

        $validated = $request->validated();

        return $this->g0StubResponse(
            $request,
            'FormRequest ConvertLeadRequest đã kiểm tra whitelist thành công (Tuần 1 G0 skeleton). Luồng chuyển đổi cơ hội CRM-AC-02 sẽ hoàn thiện ở Tuần 2 (G1).',
            ['lead' => $lead, 'customer_mode' => $validated['customer_mode']]
        );
    }

    private function g0StubResponse(Request $request, string $message, array $meta = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'g0_skeleton',
                'message' => $message,
                'meta' => $meta,
            ], 501);
        }

        return back()->with('status', $message);
    }

    private function sampleLeadForWireframe(string $leadId): Lead
    {
        $sample = new Lead([
            'lead_code' => 'LD-2026-0001',
            'source' => 'web_form',
            'name' => 'Nguyễn Văn Minh (Mẫu Wireframe G0)',
            'company_name' => 'Công ty TNHH ABC',
            'email' => 'minh.nv@abc.vn',
            'normalized_email' => 'minh.nv@abc.vn',
            'phone' => '0901234567',
            'normalized_phone' => '0901234567',
            'industry' => 'manufacturing',
            'need_type' => 'erp_upgrade',
            'need_summary' => 'Cần quản lý 30 nhân viên kinh doanh và theo dõi báo giá.',
            'consent_status' => Lead::CONSENT_OPT_IN,
            'team_code' => 'SALES-HCM-01',
        ]);
        $sample->id = ctype_digit($leadId) ? (int) $leadId : 1;
        $sample->status = Lead::STATUS_NEW;
        $sample->duplicate_review_status = Lead::DUPLICATE_CLEAR;
        $sample->completeness_score = $sample->computeCompletenessScore();
        $sample->version = 1;

        return $sample;
    }
}
