@extends('training.layout')
@section('content')
<div class="grid">
    <section class="panel">
        <h2>1. Tạo bản nháp thực hành</h2>
        <p class="muted">Bắt đầu từ dữ liệu hợp lệ bên dưới. Đọc comment trong <code>Modules/{{ $module }}/Examples/Workflow.php</code>, rồi thay dữ kiện để thử các nhánh lỗi.</p>
        <form method="post" action="{{ route($prefix.'store') }}">
            @csrf
            {{-- Key giữ nguyên khi validate lỗi; không sinh lại key ở mỗi lần bấm. --}}
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $key) }}">
            <label for="title">Tên bản nháp</label>
            <input id="title" name="title" required maxlength="120" value="{{ old('title', 'Thực hành '.$metadata['label']) }}">
            <label for="payload">Dữ liệu mẫu JSON</label>
            <p class="muted small">Số tiền là chuỗi decimal; số lượng/phút là integer. Không nhập dữ liệu khách hàng hoặc nhân viên thật.</p>
            <textarea id="payload" name="payload" rows="19" required maxlength="50000" spellcheck="false">{{ old('payload', json_encode($workflow->sample(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}</textarea>
            <button class="primary">Lưu bản nháp</button>
        </form>
    </section>
    <section class="panel">
        <h2>2. Bản nháp của bạn</h2>
        <p class="muted">Mở bản nháp để sửa có revision, chạy kiểm tra qua queue và xem lịch sử.</p>
        @forelse($records as $record)
            <a class="record" href="{{ route($prefix.'show', $record->id) }}">
                <strong>{{ $record->title }}</strong>
                <span>Revision {{ $record->revision }} · {{ $record->created_at->copy()->utc()->format('d/m/Y H:i') }} UTC</span>
            </a>
        @empty
            <div class="empty">Chưa có bản nháp. Lưu dữ liệu mẫu để bắt đầu.</div>
        @endforelse
        <nav class="pagination">
            @if($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">← Trang trước</a>@endif
            @if($records->hasMorePages())<a href="{{ $records->nextPageUrl() }}">Trang sau →</a>@endif
        </nav>
        <div class="learning">
            <h3>Quy trình phải giữ đúng</h3>
            <ol><li>Kiểm tra auth, permission và quyền trên bản ghi.</li>
                <li>Validate schema và whitelist dữ liệu.</li>
                <li>Lưu transaction + revision + audit.</li>
                <li>Dispatch sau commit, worker kiểm tra lại quyền và nguồn.</li>
                <li>Đọc kết quả theo revision; không tự áp vào chứng từ thật.</li></ol>
        </div>
    </section>
</div>
@endsection
