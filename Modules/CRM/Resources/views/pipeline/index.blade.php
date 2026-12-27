@extends('layout')

@section('title', 'CRM Pipeline Cơ hội (MF-03) | ERP Core')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('modules.crm.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; Phân hệ CRM
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pipeline Cơ hội (CRM-MF-03)</h1>
            <p class="mt-1 text-sm text-slate-600">
                Theo dõi giai đoạn, giá trị dự kiến, phiên bản hồ sơ (optimistic locking) và lịch sử chuyển bước.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.crm.opportunities.index', ['view' => $viewMode]) }}"
               class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white">
                Pipeline (MF-03)
            </a>
            <a href="{{ route('modules.crm.activities.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Lịch chăm sóc (MF-04)
            </a>
        </div>
    </div>

    {{-- Cảnh báo tách bạch giá trị dự kiến và doanh thu ghi sổ --}}
    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Lưu ý nghiệp vụ (CRM-FR-03 / CRM-AC-03):</strong>
        {{ $summary['revenue_disclaimer'] }}
        Mọi lần chuyển giai đoạn đều kiểm tra <code class="rounded bg-amber-100 px-1">version</code> (trả <code class="rounded bg-amber-100 px-1">409 Conflict</code> nếu 2 người sửa đồng thời) và bắt buộc căn cứ khi xác nhận <strong>Thắng/Thua</strong>.
    </div>

    @if (! $schemaReady)
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Chế độ thiết kế Tuần 1 (G0):</strong> Bảng <code>crm_opportunities</code> chưa được migrate trên môi trường hiện tại. Sau khi tích hợp migration của TV1 và chạy <code>php artisan migrate</code>, dữ liệu cơ hội thật sẽ hiển thị tự động tại đây.
        </div>
    @endif

    {{-- Thẻ chỉ số tổng quan Pipeline --}}
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Cơ hội đang mở</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($summary['open_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Gồm: Khảo sát, Đề xuất, Đàm phán</p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Giá trị Pipeline dự kiến</p>
            <p class="mt-2 text-2xl font-bold text-indigo-700">
                {{ number_format($summary['open_expected_value'], 0, ',', '.') }} {{ $summary['currency'] }}
            </p>
            <p class="mt-1 text-xs text-amber-700">Chỉ tiêu dự kiến — chưa ghi nhận doanh thu</p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Giá trị cơ hội Thắng (Pipeline)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">
                {{ number_format($summary['won_expected_value'], 0, ',', '.') }} {{ $summary['currency'] }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Cần bàn giao Sales (MF-05) để lập báo giá/đơn</p>
        </div>
    </div>

    {{-- Thanh chuyển chế độ xem Kanban / Bảng --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg border bg-white p-1 text-sm">
            <a href="{{ route('modules.crm.opportunities.index', ['view' => 'kanban']) }}"
               class="rounded-md px-3 py-1.5 font-medium {{ $viewMode === 'kanban' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                Dạng Kanban
            </a>
            <a href="{{ route('modules.crm.opportunities.index', ['view' => 'table']) }}"
               class="rounded-md px-3 py-1.5 font-medium {{ $viewMode === 'table' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                Dạng Bảng
            </a>
        </div>

        <div class="text-xs text-slate-500">
            Endpoint chuyển bước: <code>PATCH /modules/crm/opportunities/{id}/stage</code> &middot;
            Mở lại: <code>POST /modules/crm/opportunities/{id}/reopen</code>
        </div>
    </div>

    @if ($viewMode === 'kanban')
        {{-- Giao diện Kanban 5 giai đoạn --}}
        <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-5">
            @foreach ($stagesMeta as $stageKey => $meta)
                @php
                    $items = $grouped[$stageKey] ?? collect();
                    $totals = $stageTotals[$stageKey] ?? ['count' => 0, 'expected_value' => 0];
                @endphp
                <section class="flex flex-col rounded-xl border bg-slate-100/80 p-3">
                    <header class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <div>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $meta['badge_class'] }}">
                                {{ $meta['label'] }}
                            </span>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ number_format($totals['expected_value'], 0, ',', '.') }} {{ $summary['currency'] }}
                            </p>
                        </div>
                        <span class="rounded-full bg-white px-2 py-0.5 text-xs font-bold text-slate-700 shadow-sm">
                            {{ $totals['count'] }}
                        </span>
                    </header>

                    <div class="mt-3 space-y-3">
                        @forelse ($items as $opp)
                            <article class="rounded-lg border bg-white p-3 shadow-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs font-mono text-slate-500">{{ $opp->opportunity_code }}</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                        v{{ $opp->version }}
                                    </span>
                                </div>
                                <h3 class="mt-1 text-sm font-semibold text-slate-900">{{ $opp->title }}</h3>
                                <p class="mt-1 text-sm font-bold text-indigo-700">
                                    {{ number_format((float) $opp->expected_value, 0, ',', '.') }} {{ $opp->currency }}
                                </p>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1 text-xs text-slate-500">
                                    <span>Xác suất: {{ $opp->probability }}%</span>
                                    <span>Chốt DK: {{ optional($opp->expected_close_date)->format('d/m/Y') ?? '—' }}</span>
                                </div>
                                <div class="mt-2 flex items-center justify-between border-t pt-2 text-xs text-slate-500">
                                    <span>{{ $opp->owner?->name ?? 'Chưa phân công' }}</span>
                                    @if ($opp->reopened_count > 0)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[11px] text-amber-800">
                                            Mở lại ×{{ $opp->reopened_count }}
                                        </span>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="rounded-lg border border-dashed border-slate-300 bg-white/60 p-4 text-center text-xs text-slate-400">
                                Chưa có cơ hội ở giai đoạn {{ $meta['label'] }}
                            </div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @else
        {{-- Giao diện Bảng chi tiết --}}
        <div class="mt-5 overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Mã cơ hội</th>
                        <th class="px-4 py-3">Tiêu đề</th>
                        <th class="px-4 py-3">Giai đoạn</th>
                        <th class="px-4 py-3 text-right">Xác suất</th>
                        <th class="px-4 py-3 text-right">Giá trị dự kiến</th>
                        <th class="px-4 py-3">Ngày chốt dự kiến</th>
                        <th class="px-4 py-3">Phụ trách</th>
                        <th class="px-4 py-3 text-center">Version</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($opportunities as $opp)
                        @php $meta = $stagesMeta[$opp->stage] ?? ['label' => $opp->stage, 'badge_class' => 'bg-slate-100 text-slate-700']; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $opp->opportunity_code }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $opp->title }}
                                @if ($opp->reopened_count > 0)
                                    <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[11px] text-amber-800">
                                        Mở lại ×{{ $opp->reopened_count }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $meta['badge_class'] }}">
                                    {{ $meta['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">{{ $opp->probability }}%</td>
                            <td class="px-4 py-3 text-right font-semibold text-indigo-700">
                                {{ number_format((float) $opp->expected_value, 0, ',', '.') }} {{ $opp->currency }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ optional($opp->expected_close_date)->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $opp->owner?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs">v{{ $opp->version }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                Chưa có dữ liệu cơ hội trong Pipeline.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
