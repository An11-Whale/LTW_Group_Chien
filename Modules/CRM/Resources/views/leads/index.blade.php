@extends('layout')

@section('title', 'CRM Tiếp nhận & Quản lý Lead (MF-01) | ERP Core')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('modules.crm.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; Phân hệ CRM
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Tiếp nhận &amp; Phân công Lead (CRM-MF-01)</h1>
            <p class="mt-1 text-sm text-slate-600">
                Quản lý nguồn tiếp nhận, kiểm tra trùng sơ bộ theo email/điện thoại chuẩn hóa, phân công phụ trách và hạn liên hệ đầu tiên.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('modules.crm.leads.index') }}"
               class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white">
                Lead (MF-01)
            </a>
            <a href="{{ route('modules.crm.leads.show', ['lead' => 1]) }}"
               class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Chi tiết &amp; Chuyển đổi (MF-02 / AI-01)
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <p class="font-semibold">Dữ liệu chưa hợp lệ:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Quy tắc cốt lõi (CRM-AC-01 / CRM-RQ-CORE-01):</strong>
        Mọi form đều gửi kèm <code class="rounded bg-amber-100 px-1">idempotency_key</code> (UUID) để tránh tạo Lead trùng khi gửi lặp.
        Email dùng chung chuyển trạng thái <code class="rounded bg-amber-100 px-1">needs_review</code>, không tự động gộp hồ sơ.
    </div>

    @if (! $schemaReady)
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Chế độ thiết kế Tuần 1 (G0):</strong> Bảng <code>crm_leads</code> chưa được migrate trên nhánh hiện tại. Sau khi tích hợp migration của TV1 và chạy <code>php artisan migrate</code>, dữ liệu Lead thật sẽ hiển thị tại đây.
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tổng Lead trong phạm vi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mới tiếp nhận</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600">{{ number_format($summary['new_count']) }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nghi trùng cần review</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($summary['needs_review_count']) }}</p>
        </div>
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Đủ điều kiện (Qualified)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($summary['qualified_count']) }}</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="rounded-xl border bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-900">Tiếp nhận Lead đơn (CRM-FR-01)</h2>
            <p class="mt-1 text-xs text-slate-500">Validate qua <code>StoreLeadRequest</code> whitelist; server tự tính <code>normalized_email</code>, <code>normalized_phone</code> và <code>completeness_score</code>.</p>

            <form method="post" action="{{ route('modules.crm.leads.store') }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_name">Họ tên liên hệ *</label>
                    <input id="lead_name" name="name" type="text" value="{{ old('name') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Nguyễn Văn Minh">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_company">Công ty</label>
                    <input id="lead_company" name="company_name" type="text" value="{{ old('company_name') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Công ty TNHH ABC">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_email">Email</label>
                    <input id="lead_email" name="email" type="email" value="{{ old('email') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="minh.nv@abc.vn">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_phone">Số điện thoại</label>
                    <input id="lead_phone" name="phone" type="text" value="{{ old('phone') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="0901234567">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_source">Nguồn tiếp nhận *</label>
                    <select id="lead_source" name="source" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($sources as $source)
                            <option value="{{ $source }}" @selected(old('source') === $source)>{{ $source }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_consent">Trạng thái đồng ý (Consent) *</label>
                    <select id="lead_consent" name="consent_status" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($consentStatuses as $consent)
                            <option value="{{ $consent }}" @selected(old('consent_status') === $consent)>{{ $consent }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_team">Mã đội phụ trách (team_code) *</label>
                    <input id="lead_team" name="team_code" type="text" value="{{ old('team_code', 'SALES-HCM-01') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="lead_due">Hạn liên hệ đầu tiên</label>
                    <input id="lead_due" name="first_contact_due_at" type="datetime-local" value="{{ old('first_contact_due_at') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700" for="lead_need">Tóm tắt nhu cầu</label>
                    <textarea id="lead_need" name="need_summary" rows="2"
                              class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                              placeholder="Mô tả nhu cầu, quy mô nhân sự, thời điểm dự kiến...">{{ old('need_summary') }}</textarea>
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                        Tiếp nhận Lead
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Import CSV Lead</h2>
            <p class="mt-1 text-xs text-slate-500">Dòng lỗi được trả về danh sách (<code>row</code>, <code>errors</code>) để sửa, không tạo dữ liệu rác.</p>

            <form method="post" action="{{ route('modules.crm.leads.import') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="import_source">Nguồn mặc định *</label>
                    <select id="import_source" name="source" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="csv_import">csv_import</option>
                        @foreach ($sources as $source)
                            @if ($source !== 'csv_import')
                                <option value="{{ $source }}">{{ $source }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="import_team">Đội phụ trách *</label>
                    <input id="import_team" name="team_code" type="text" value="SALES-HCM-01" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700" for="csv_file">Tệp CSV (tối đa 2MB)</label>
                    <input id="csv_file" name="csv_file" type="file" accept=".csv,.txt"
                           class="mt-1 block w-full text-xs text-slate-600">
                </div>

                <button type="submit" class="w-full rounded-lg border border-indigo-600 bg-white px-4 py-2 text-sm font-medium text-indigo-600 hover:bg-indigo-50">
                    Kiểm tra &amp; Import CSV
                </button>
            </form>
        </section>
    </div>

    <section class="mt-6 rounded-xl border bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-900">Danh sách Lead theo quyền truy cập</h2>
            <span class="text-xs text-slate-500">Múi giờ hiển thị: Asia/Ho_Chi_Minh (UTC+7)</span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Mã Lead</th>
                        <th class="px-3 py-2">Liên hệ / Công ty</th>
                        <th class="px-3 py-2">Nguồn &amp; Consent</th>
                        <th class="px-3 py-2">Trạng thái</th>
                        <th class="px-3 py-2">Kiểm tra trùng</th>
                        <th class="px-3 py-2">Đội / Hạn liên hệ</th>
                        <th class="px-3 py-2 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @if ($leads && $leads->count() > 0)
                        @foreach ($leads as $item)
                            <tr>
                                <td class="px-3 py-3 font-mono text-xs text-slate-700">{{ $item->lead_code }}</td>
                                <td class="px-3 py-3">
                                    <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->company_name ?? 'Chưa rõ công ty' }} · {{ $item->email ?? $item->phone }}</div>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">{{ $item->source }} ({{ $item->consent_status }})</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $item->status }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->duplicate_review_status === 'needs_review' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $item->duplicate_review_status }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    <div>{{ $item->team_code }}</div>
                                    <div>{{ optional($item->first_contact_due_at)->format('d/m/Y H:i') ?? 'Chưa đặt hạn' }}</div>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('modules.crm.leads.show', ['lead' => $item->id]) }}"
                                       class="text-xs font-medium text-indigo-600 hover:text-indigo-500">
                                        Mở hồ sơ &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td class="px-3 py-3 font-mono text-xs text-slate-700">LD-2026-0001</td>
                            <td class="px-3 py-3">
                                <div class="font-medium text-slate-900">Nguyễn Văn Minh (Mẫu G0)</div>
                                <div class="text-xs text-slate-500">Công ty TNHH ABC · minh.nv@abc.vn</div>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">web_form (opt_in)</td>
                            <td class="px-3 py-3">
                                <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">new</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">clear</span>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">SALES-HCM-01</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('modules.crm.leads.show', ['lead' => 1]) }}"
                                   class="text-xs font-medium text-indigo-600 hover:text-indigo-500">
                                    Xem màn hình MF-02 &rarr;
                                </a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if ($leads)
            <div class="mt-4">{{ $leads->links() }}</div>
        @endif
    </section>
@endsection
