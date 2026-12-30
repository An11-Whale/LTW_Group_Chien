@extends('layout')

@section('title', 'Tạo gói dịch vụ mới')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Tạo gói dịch vụ & Phiên bản đầu tiên</h1>
        <a href="{{ route('modules.subscriptions.index') }}" class="text-sm text-slate-600 hover:underline">← Quay lại danh sách</a>
    </div>

    <div id="alertBox" class="hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"></div>

    <form id="createPlanForm" class="space-y-6 rounded-xl border bg-white p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Mã gói *</label>
                <input name="code" required placeholder="VD: PRO-MONTH" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Tên gói *</label>
                <input name="name" required placeholder="VD: Gói Pro Hàng Tháng" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Mô tả</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border px-3 py-2 text-sm"></textarea>
        </div>

        <hr>
        <h2 class="text-base font-semibold">Cấu hình Phiên bản v1 (Nháp)</h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Giá</label>
                <input name="price" type="number" step="0.01" min="0" placeholder="299000" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Tiền tệ</label>
                <select name="currency" class="w-full rounded-lg border px-3 py-2 text-sm">
                    @foreach(config('subscriptions_options.allowed_currencies', ['VND', 'USD']) as $cur)
                        <option value="{{ $cur }}">{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Chu kỳ</label>
                <select name="billing_cycle" class="w-full rounded-lg border px-3 py-2 text-sm">
                    @foreach(\Modules\Subscriptions\Enums\BillingCycle::cases() as $cycle)
                        <option value="{{ $cycle->value }}">{{ $cycle->value }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Hiệu lực từ</label>
                <input name="effective_from" type="date" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Hiệu lực đến</label>
                <input name="effective_to" type="date" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <label class="text-sm font-medium">Quyền lợi (Entitlements)</label>
                <button type="button" id="addEntitlementBtn" class="rounded border px-2.5 py-1 text-xs hover:bg-slate-50">+ Thêm dòng</button>
            </div>
            <div id="entitlementRows" class="space-y-2"></div>
        </div>

        <div class="flex justify-end gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Lưu gói & Phiên bản
            </button>
        </div>
    </form>
</div>

<script>
const csrfToken = @json(csrf_token());
const rowsEl = document.getElementById('entitlementRows');
const alertBox = document.getElementById('alertBox');

function addRow(code = '', name = '', limit = '', unit = '') {
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center';
    div.innerHTML = `
        <input placeholder="Mã (vd: max_users)" value="${code}" class="col-span-3 rounded border px-2 py-1.5 text-xs ent-code">
        <input placeholder="Tên quyền lợi" value="${name}" class="col-span-4 rounded border px-2 py-1.5 text-xs ent-name">
        <input placeholder="Giới hạn" value="${limit}" class="col-span-2 rounded border px-2 py-1.5 text-xs ent-limit">
        <input placeholder="Đơn vị" value="${unit}" class="col-span-2 rounded border px-2 py-1.5 text-xs ent-unit">
        <button type="button" class="col-span-1 text-xs text-red-600 hover:underline" onclick="this.parentElement.remove()">Xóa</button>
    `;
    rowsEl.appendChild(div);
}
document.getElementById('addEntitlementBtn').addEventListener('click', () => addRow());
addRow('max_users', 'Số người dùng tối đa', '20', 'user');

document.getElementById('createPlanForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    alertBox.classList.add('hidden');
    const fd = new FormData(e.target);

    const planRes = await fetch('/modules/subscriptions/api/plans', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({
            code: fd.get('code'),
            name: fd.get('name'),
            description: fd.get('description') || null,
            request_key: crypto.randomUUID(),
        }),
    });
    const planJson = await planRes.json();
    if (!planRes.ok) {
        alertBox.textContent = planJson.message || 'Không tạo được gói.';
        alertBox.classList.remove('hidden');
        return;
    }

    const entitlements = [...rowsEl.children].map(row => ({
        code: row.querySelector('.ent-code').value.trim(),
        name: row.querySelector('.ent-name').value.trim(),
        limit_value: row.querySelector('.ent-limit').value.trim() || null,
        unit: row.querySelector('.ent-unit').value.trim() || null,
    })).filter(x => x.code && x.name);

    const verRes = await fetch(`/modules/subscriptions/api/plans/${planJson.data.id}/versions`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify({
            price: fd.get('price') || null,
            currency: fd.get('currency'),
            billing_cycle: fd.get('billing_cycle'),
            effective_from: fd.get('effective_from') || null,
            effective_to: fd.get('effective_to') || null,
            request_key: crypto.randomUUID(),
            entitlements,
        }),
    });
    const verJson = await verRes.json();
    if (!verRes.ok) {
        alertBox.textContent = verJson.message || 'Tạo gói xong nhưng lỗi khi tạo phiên bản.';
        alertBox.classList.remove('hidden');
        return;
    }

    window.location.href = `/modules/subscriptions/plans/${planJson.data.id}`;
});
</script>
@endsection