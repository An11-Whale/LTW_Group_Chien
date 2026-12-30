@extends('layout')

@section('title', 'Gói dịch vụ định kỳ — Subscriptions')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Gói dịch vụ định kỳ</h1>
            <p class="text-sm text-slate-500">Quản lý gói, phiên bản giá, quyền lợi và quy trình phê duyệt (SUB-MF-01).</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="/modules/subscriptions/examples" class="rounded-lg border bg-white px-3 py-2 text-sm hover:bg-slate-50">
                Trang Examples
            </a>
            @can('subscriptions.plans.manage')
                <a href="{{ route('modules.subscriptions.plans.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    + Tạo gói mới
                </a>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('modules.subscriptions.index') }}" class="flex flex-wrap gap-3 rounded-xl border bg-white p-4">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm theo mã hoặc tên gói..."
               class="w-64 rounded-lg border px-3 py-2 text-sm">
        <select name="status" class="rounded-lg border px-3 py-2 text-sm">
            <option value="">-- Tất cả trạng thái --</option>
            @foreach(\Modules\Subscriptions\Enums\PlanStatus::cases() as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>
                    {{ $st->label() }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-900">Lọc</button>
    </form>

    <div class="overflow-hidden rounded-xl border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Mã gói</th>
                    <th class="px-4 py-3">Tên gói</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3">Revision</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($plans as $plan)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-medium">{{ $plan->code }}</td>
                        <td class="px-4 py-3">{{ $plan->name }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium">
                                {{ $plan->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">v{{ $plan->revision }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('modules.subscriptions.plans.show', $plan->id) }}"
                               class="text-indigo-600 hover:underline font-medium">Chi tiết →</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">Chưa có gói dịch vụ nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $plans->withQueryString()->links() }}
    </div>
</div>
@endsection