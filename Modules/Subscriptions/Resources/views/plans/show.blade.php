@extends('layout')

@section('title', 'Chi tiết gói ' . $plan->code)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('modules.subscriptions.index') }}" class="text-sm text-slate-500 hover:underline">← Danh sách gói</a>
            <h1 class="mt-1 text-2xl font-bold">{{ $plan->name }} <span class="font-mono text-base text-slate-500">({{ $plan->code }})</span></h1>
            <p class="text-sm text-slate-600">
                Trạng thái: <strong>{{ $plan->status->label() }}</strong> · Revision: <strong>{{ $plan->revision }}</strong>
                @if($plan->activeVersion)
                    · Đang công bố: <strong>v{{ $plan->activeVersion->version_no }}</strong>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('subscriptions.plans.manage')
                @if($plan->status !== \Modules\Subscriptions\Enums\PlanStatus::Retired)
                    <button type="button" onclick="editPlan()" class="rounded-lg border bg-white px-3 py-2 text-sm hover:bg-slate-50">
                        Sửa thông tin gói
                    </button>
                    <button type="button" onclick="createNewVersion()" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">
                        + Tạo phiên bản mới
                    </button>
                @endif
            @endcan

            @can('subscriptions.plans.approve')
                @if($plan->status !== \Modules\Subscriptions\Enums\PlanStatus::Retired)
                    <button type="button" onclick="retirePlan()" class="rounded-lg bg-rose-600 px-3 py-2 text-sm text-white hover:bg-rose-700">
                        Ngừng bán (Retire)
                    </button>
                @endif
            @endcan
        </div>
    </div>

    <div id="msgBox" class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"></div>

    <div class="rounded-xl border bg-white p-5">
        <h2 class="mb-3 text-lg font-semibold">Lịch sử phiên bản ({{ $plan->versions->count() }})</h2>
        <div class="space-y-4">
            @forelse($plan->versions as $ver)
                <div class="rounded-lg border p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="font-semibold">Phiên bản v{{ $ver->version_no }}</span>
                            <span class="ml-2 rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $ver->status->value }}</span>
                            <span class="ml-2 text-sm text-slate-600">
                                Giá: <strong>{{ $ver->price ?? 'Chưa nhập' }} {{ $ver->currency }}</strong> / {{ $ver->billing_cycle->value }}
                            </span>
                            <span class="ml-2 text-xs text-slate-400">rev {{ $ver->revision }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($ver->status === \Modules\Subscriptions\Enums\PlanVersionStatus::Draft)
                                @can('subscriptions.plans.manage')
                                    <button onclick="callAction('/modules/subscriptions/api/plans/{{ $plan->id }}/versions/{{ $ver->id }}/submit', {{ $ver->revision }})"
                                            class="rounded bg-amber-600 px-3 py-1 text-xs font-medium text-white">Trình duyệt (Submit)</button>
                                @endcan
                            @elseif($ver->status === \Modules\Subscriptions\Enums\PlanVersionStatus::PendingApproval)
                                @can('subscriptions.plans.approve')
                                    <button onclick="callAction('/modules/subscriptions/api/plans/{{ $plan->id }}/versions/{{ $ver->id }}/approve', {{ $ver->revision }})"
                                            class="rounded bg-emerald-600 px-3 py-1 text-xs font-medium text-white">Phê duyệt (Approve)</button>
                                    <button onclick="rejectVersion({{ $ver->id }}, {{ $ver->revision }})"
                                            class="rounded bg-rose-600 px-3 py-1 text-xs font-medium text-white">Từ chối (Reject)</button>
                                @endcan
                            @elseif($ver->status === \Modules\Subscriptions\Enums\PlanVersionStatus::Approved)
                                @can('subscriptions.plans.approve')
                                    <button onclick="callAction('/modules/subscriptions/api/plans/{{ $plan->id }}/versions/{{ $ver->id }}/publish', {{ $ver->revision }})"
                                            class="rounded bg-indigo-600 px-3 py-1 text-xs font-medium text-white">Công bố (Publish)</button>
                                @endcan
                            @endif
                        </div>
                    </div>

                    @if($ver->entitlements->isNotEmpty())
                        <ul class="mt-2 list-disc pl-5 text-xs text-slate-600">
                            @foreach($ver->entitlements as $ent)
                                <li><code>{{ $ent->code }}</code> — {{ $ent->name }}: {{ $ent->limit_value ?? '∞' }} {{ $ent->unit }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-400">Chưa có phiên bản nào.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-xl border bg-white p-5">
        <h2 class="mb-3 text-lg font-semibold">Nhật ký tác động (Audit Log)</h2>
        <div class="space-y-1 text-xs text-slate-600">
            @forelse($audits as $log)
                <div class="border-b py-1.5">
                    <strong>{{ $log->created_at }}</strong> — [{{ $log->entity_type }} #{{ $log->entity_id }}] <code>{{ $log->action }}</code>
                    @if($log->reason) · Lý do: {{ $log->reason }} @endif
                </div>
            @empty
                <p class="text-slate-400">Chưa có log.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
const csrfToken = @json(csrf_token());
const msgBox = document.getElementById('msgBox');

async function requestApi(url, method, body) {
    msgBox.classList.add('hidden');
    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        msgBox.textContent = data.message || `Lỗi HTTP ${res.status}`;
        msgBox.classList.remove('hidden');
        return;
    }
    window.location.reload();
}

function callAction(url, rev, reason = null) {
    requestApi(url, 'POST', { expected_revision: rev, idempotency_key: crypto.randomUUID(), reason });
}

function rejectVersion(verId, rev) {
    const reason = prompt('Nhập lý do từ chối (bắt buộc):');
    if (!reason || !reason.trim()) return;
    callAction(`/modules/subscriptions/api/plans/{{ $plan->id }}/versions/${verId}/reject`, rev, reason.trim());
}

function editPlan() {
    const name = prompt('Tên gói mới:', @json($plan->name));
    if (!name || !name.trim()) return;
    requestApi('/modules/subscriptions/api/plans/{{ $plan->id }}', 'PATCH', {
        name: name.trim(),
        expected_revision: {{ $plan->revision }},
    });
}

function retirePlan() {
    const reason = prompt('Lý do ngừng bán gói:');
    if (reason === null) return;
    requestApi('/modules/subscriptions/api/plans/{{ $plan->id }}/retire', 'POST', {
        expected_revision: {{ $plan->revision }},
        reason: reason || null,
    });
}

function createNewVersion() {
    const price = prompt('Nhập giá cho phiên bản mới (VND):', '299000');
    if (price === null) return;
    requestApi('/modules/subscriptions/api/plans/{{ $plan->id }}/versions', 'POST', {
        price: price || null,
        currency: 'VND',
        billing_cycle: 'month',
        effective_from: new Date().toISOString().slice(0, 10),
        request_key: crypto.randomUUID(),
    });
}
</script>
@endsection