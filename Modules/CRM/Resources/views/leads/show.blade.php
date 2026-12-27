@extends('layout')

@section('title', 'Chi tiết Lead, Chuyển đổi & AI Scoring (MF-02 / MF-06) | ERP Core')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('modules.crm.leads.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                &larr; Danh sách Lead (MF-01)
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                {{ $lead->name }}
                <span class="ml-2 rounded-md bg-slate-100 px-2 py-0.5 font-mono text-sm font-normal text-slate-700">{{ $lead->lead_code }}</span>
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $lead->company_name ?? 'Chưa rõ công ty' }} · Nguồn: <strong>{{ $lead->source }}</strong> · Phiên bản hồ sơ: <strong>v{{ $lead->version }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full bg-indigo-100 px-3 py-1 text-indigo-800">Trạng thái: {{ $lead->status }}</span>
            <span class="rounded-full {{ $lead->duplicate_review_status === 'needs_review' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }} px-3 py-1">
                Trùng: {{ $lead->duplicate_review_status }}
            </span>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">
                Độ đầy đủ: {{ number_format((float) $lead->completeness_score * 100, 0) }}%
            </span>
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

    @if (! $schemaReady)
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Chế độ thiết kế Tuần 1 (G0):</strong> Đang hiển thị dữ liệu wireframe mẫu. Khi migration của TV1 được tích hợp, hồ sơ thật từ <code>crm_leads</code> sẽ nạp tại đây.
        </div>
    @endif

    @if (count($missingFields) > 0)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <strong>Cảnh báo thiếu trường bắt buộc (CRM-RQ-CORE-02):</strong>
            Còn thiếu: <code>{{ implode(', ', $missingFields) }}</code>. Dù điểm AI cao vẫn <strong>không</strong> được tự động chuyển sang Qualified.
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">1. Đánh giá Lead (Qualification — CRM-MF-02)</h2>
                <p class="mt-1 text-xs text-slate-500">Giữ lý do quyết định của con người; nếu loại (Disqualified) bắt buộc ghi rõ lý do.</p>

                <form method="post" action="{{ route('modules.crm.leads.qualify', ['lead' => $lead->id]) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="version" value="{{ $lead->version }}">

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="qualify_decision">Quyết định *</label>
                        <select id="qualify_decision" name="decision" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="qualified">Đủ điều kiện (Qualified)</option>
                            <option value="disqualified">Không phù hợp (Disqualified)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="qualify_need_type">Loại nhu cầu</label>
                        <input id="qualify_need_type" name="need_type" type="text" value="{{ old('need_type', $lead->need_type) }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700" for="qualify_need_summary">Nhu cầu chi tiết</label>
                        <textarea id="qualify_need_summary" name="need_summary" rows="2"
                                  class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('need_summary', $lead->need_summary) }}</textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700" for="disqualification_reason">Lý do loại (bắt buộc nếu chọn Không phù hợp)</label>
                        <input id="disqualification_reason" name="disqualification_reason" type="text" value="{{ old('disqualification_reason') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Ví dụ: Ngân sách chưa phù hợp trong quý này">
                    </div>

                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                            Lưu đánh giá Lead
                        </button>
                    </div>
                </form>
            </section>

            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">2. Chuyển đổi sang Cơ hội (CRM-AC-02)</h2>
                <p class="mt-1 text-xs text-slate-500">Gửi kèm <code>idempotency_key</code> &amp; <code>version</code> để chống tạo nhiều khách hàng/cơ hội khi double-click hoặc retry.</p>

                <form method="post" action="{{ route('modules.crm.leads.convert', ['lead' => $lead->id]) }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="version" value="{{ $lead->version }}">

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="customer_mode">Hồ sơ khách hàng *</label>
                        <select id="customer_mode" name="customer_mode" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="new">Tạo khách hàng mới</option>
                            <option value="existing">Liên kết khách hàng hiện hữu</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="existing_customer_id">ID Khách hàng hiện hữu (nếu liên kết)</label>
                        <input id="existing_customer_id" name="existing_customer_id" type="number" min="1" value="{{ old('existing_customer_id') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="VD: 42">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700" for="opportunity_title">Tên cơ hội *</label>
                        <input id="opportunity_title" name="opportunity_title" type="text" required
                               value="{{ old('opportunity_title', 'Cơ hội: '.$lead->company_name) }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="expected_value">Giá trị dự kiến</label>
                        <input id="expected_value" name="expected_value" type="number" step="0.01" min="0" value="{{ old('expected_value', '150000000') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="expected_close_date">Ngày dự kiến chốt</label>
                        <input id="expected_close_date" name="expected_close_date" type="date" value="{{ old('expected_close_date') }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                            Chuyển đổi thành Cơ hội
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Chấm xác suất AI (CRM-MF-06)</h2>
                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">CRM-AI-01</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Chấm theo snapshot tại <code>cutoff_at</code>. Nếu hồ sơ Lead thay đổi (tăng <code>version</code>) hoặc thu hồi quyền, đề nghị cũ tự động <code>expired</code>.
                </p>

                <form method="post" action="{{ route('modules.crm.ai.score', ['lead' => $lead->id]) }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="subject_version" value="{{ $lead->version }}">
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                        Chấm xác suất chuyển đổi (AI-01)
                    </button>
                </form>

                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700">Trạng thái:</span>
                        <span class="rounded bg-slate-200 px-2 py-0.5 font-mono text-slate-700">chưa chạy (G0)</span>
                    </div>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-slate-500">P(won):</span>
                            <p class="font-mono text-sm font-bold text-slate-900">—</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Confidence:</span>
                            <p class="font-mono text-sm font-bold text-slate-900">—</p>
                        </div>
                    </div>
                    <div class="mt-2">
                        <span class="text-slate-500">cutoff_at:</span>
                        <span class="font-mono text-slate-700">—</span>
                    </div>
                    <div class="mt-2">
                        <span class="text-slate-500">Top factors:</span>
                        <p class="italic text-slate-500">Hiển thị tại Tuần 4 (G3) khi kết nối model TV4.</p>
                    </div>
                </div>

                <form method="post" action="{{ route('modules.crm.ai.decide', ['prediction' => 1]) }}" class="mt-4 space-y-3 border-t pt-4">
                    @csrf
                    <input type="hidden" name="subject_version" value="{{ $lead->version }}">
                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="ai_decision">Quyết định với gợi ý AI</label>
                        <select id="ai_decision" name="decision" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                            <option value="accepted">Chấp nhận (Accepted)</option>
                            <option value="rejected">Từ chối (Rejected)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700" for="ai_reason">Lý do quyết định *</label>
                        <input id="ai_reason" name="decision_reason" type="text" required
                               class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs"
                               placeholder="Ghi rõ căn cứ chấp nhận hoặc từ chối">
                    </div>
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Lưu quyết định AI
                    </button>
                </form>
            </section>

            <section class="rounded-xl border bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Snapshot đầu vào CRM-AI-01 (Đối chiếu TV1/TV4)</h3>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-[11px] text-slate-100">{{ json_encode($ai01Snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            </section>
        </aside>
    </div>
@endsection
