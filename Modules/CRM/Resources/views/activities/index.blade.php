@extends('layout')

@section('title', 'CRM Lịch chăm sóc khách hàng (MF-04) | ERP Core')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('modules.crm.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; Phân hệ CRM
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Lịch hoạt động chăm sóc (CRM-MF-04)</h1>
            <p class="mt-1 text-sm text-slate-600">
                Lập lịch gọi, họp, nhắc việc; ghi nhận kết quả thực tế; cảnh báo xung đột lịch và chuyển giao khi nghỉ.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.crm.opportunities.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Pipeline (MF-03)
            </a>
            <a href="{{ route('modules.crm.activities.index') }}"
               class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white">
                Lịch chăm sóc (MF-04)
            </a>
        </div>
    </div>

    {{-- Thông báo quy tắc cốt lõi CRM-AC-04 --}}
    <div class="mt-5 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
        <strong>Quy tắc cốt lõi (CRM-AC-04):</strong> {{ $summary['ac04_notice'] }}
        Múi giờ hiển thị chuẩn: <code class="rounded bg-indigo-100 px-1">{{ $summary['default_timezone'] }}</code>.
        Ghi chú riêng (<code class="rounded bg-indigo-100 px-1">is_private = true</code>) bị chặn tuyệt đối với người ngoài đội.
    </div>

    @if (! $schemaReady)
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Chế độ thiết kế Tuần 1 (G0):</strong> Bảng <code>crm_activities</code> chưa được migrate trên môi trường hiện tại. Sau khi tích hợp migration của TV1 và chạy <code>php artisan migrate</code>, lịch chăm sóc sẽ hiển thị tự động.
        </div>
    @endif

    {{-- Thẻ thống kê hoạt động --}}
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Đang dự kiến</p>
            <p class="mt-2 text-2xl font-bold text-blue-700">{{ number_format($summary['scheduled_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Chờ thực hiện và ghi nhận kết quả</p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quá hạn nhắc (chưa xong)</p>
            <p class="mt-2 text-2xl font-bold text-amber-700">{{ number_format($summary['overdue_count']) }}</p>
            <p class="mt-1 text-xs text-amber-700">Không tự đánh dấu hoàn thành khi quá giờ</p>
        </div>

        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Đã hoàn thành</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($summary['completed_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Đã lưu kết quả thực tế (outcome)</p>
        </div>
    </div>

    {{-- Bộ lọc lịch chăm sóc --}}
    <form method="get" action="{{ route('modules.crm.activities.index') }}"
          class="mt-6 flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4 shadow-sm">
        <div>
            <label for="filter-type" class="block text-xs font-semibold text-slate-600">Loại hoạt động</label>
            <select id="filter-type" name="type" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">Tất cả loại</option>
                @foreach ($typesMeta as $typeKey => $typeLabel)
                    <option value="{{ $typeKey }}" @selected($typeFilter === $typeKey)>{{ $typeLabel }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-status" class="block text-xs font-semibold text-slate-600">Trạng thái</label>
            <select id="filter-status" name="status" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">Tất cả trạng thái</option>
                @foreach ($statusesMeta as $statusKey => $statusMeta)
                    <option value="{{ $statusKey }}" @selected($statusFilter === $statusKey)>{{ $statusMeta['label'] }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="rounded-lg bg-slate-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-800">
            Lọc lịch
        </button>
    </form>

    {{-- Bảng danh sách hoạt động chăm sóc --}}
    <div class="mt-5 overflow-x-auto rounded-xl border bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3">Loại</th>
                    <th class="px-4 py-3">Tiêu đề & Liên kết</th>
                    <th class="px-4 py-3">Thời gian & Múi giờ</th>
                    <th class="px-4 py-3">Phụ trách</th>
                    <th class="px-4 py-3">Phạm vi</th>
                    <th class="px-4 py-3">Trạng thái</th>
                    <th class="px-4 py-3">Kết quả (Outcome)</th>
                    <th class="px-4 py-3 text-center">Version</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($activities as $act)
                    @php
                        $statusMeta = $statusesMeta[$act->status] ?? ['label' => $act->status, 'badge_class' => 'bg-slate-100 text-slate-700'];
                        $typeLabel = $typesMeta[$act->activity_type] ?? $act->activity_type;
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-700">{{ $typeLabel }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $act->subject }}</p>
                            @if ($act->opportunity)
                                <p class="text-xs text-slate-500">
                                    Cơ hội: <span class="font-mono">{{ $act->opportunity->opportunity_code }}</span> — {{ $act->opportunity->title }}
                                </p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            <p class="font-medium text-slate-800">{{ optional($act->due_at)->format('d/m/Y H:i') ?? '—' }}</p>
                            <p class="text-slate-500">{{ $act->timezone }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-700">
                            <p class="font-medium">{{ $act->assignee?->name ?? '—' }}</p>
                            @if ($act->delegatedFrom)
                                <p class="text-amber-700">Chuyển giao từ: {{ $act->delegatedFrom->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if ($act->is_private)
                                <span class="rounded-full bg-rose-100 px-2 py-0.5 font-semibold text-rose-800">Riêng tư đội</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">Nội bộ đội</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusMeta['badge_class'] }}">
                                {{ $statusMeta['label'] }}
                            </span>
                            @if ($act->isOverdue())
                                <span class="mt-1 block text-[11px] font-semibold text-amber-700">Quá hạn nhắc</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $act->outcome ?? '—' }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">v{{ $act->version }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                            Chưa có hoạt động chăm sóc nào trong phạm vi hiển thị.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
