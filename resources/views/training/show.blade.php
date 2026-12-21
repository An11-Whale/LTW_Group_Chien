@extends('training.layout')
@section('content')
@php($labels = ['queued'=>'Chờ worker','running'=>'Đang kiểm tra','passed'=>'Đạt kiểm tra mẫu','needs_attention'=>'Cần xem lại','expired'=>'Hết hiệu lực','failed'=>'Thất bại'])
<div class="grid">
    <section class="panel">
        <h2>{{ $record->title }}</h2>
        <p class="muted">Revision {{ $record->revision }} · ID <code>{{ $record->id }}</code></p>
        <form method="post" action="{{ route($prefix.'update', $record->id) }}">
            @csrf @method('PUT')
            <input type="hidden" name="revision" value="{{ old('revision', $record->revision) }}">
            <label for="title">Tên bản nháp</label>
            <input id="title" name="title" required maxlength="120" value="{{ old('title', $record->title) }}">
            <label for="payload">Dữ liệu của revision này</label>
            <textarea id="payload" name="payload" rows="20" required maxlength="50000" spellcheck="false">{{ old('payload', json_encode($record->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}</textarea>
            <button class="primary">Lưu thay đổi</button>
        </form>
        <p class="small muted">Hai tab cùng sửa: tab cũ nhận 409. Sửa dữ kiện làm kết quả nền cũ hết hiệu lực; phải chạy lại trên revision mới.</p>
    </section>
    <section class="panel">
        <h2>Kiểm tra nền</h2>
        <form method="post" action="{{ route($prefix.'check', $record->id) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $record->revision }}">
            <input type="hidden" name="idempotency_key" value="{{ $key }}">
            <button class="primary">Đưa revision {{ $record->revision }} vào queue</button>
        </form>
        <p class="small muted">Queue <code>examples</code>. Có thể tải lại trang; polling chỉ cập nhật kết quả, không xóa nội dung bạn đang sửa.</p>
        @forelse($runs as $run)
            <article class="run" data-run-status="{{ $run->status }}"
                data-status-url="{{ route($prefix.'status', [$record->id, $run->id]) }}">
                <div class="run-heading"><strong data-state>{{ $labels[$run->status] ?? $run->status }}</strong>
                    <span>Revision {{ $run->revision }}{{ $run->revision !== $record->revision ? ' · bản cũ' : '' }}</span></div>
                <p class="small muted">Run {{ $run->id }}</p>
                <pre data-result>{{ $run->result ? json_encode($run->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ($run->error_code ?? 'Chưa có kết quả.') }}</pre>
            </article>
        @empty
            <div class="empty">Chưa có lần kiểm tra. Bấm nút trên để quan sát queue.</div>
        @endforelse
    </section>
</div>
<section class="panel audit">
    <h2>Lịch sử dữ liệu bất biến</h2>
    <p class="muted small">Mỗi lần sửa lưu một snapshot riêng. Audit hash không thay thế dữ liệu nguồn.</p>
    <nav class="docs">@foreach($revisions as $snapshot)
        <a href="{{ route($prefix.'revision', [$record->id, $snapshot->revision]) }}">Revision {{ $snapshot->revision }} ↗</a>
    @endforeach</nav>
    <h2>Nhật ký thao tác</h2>
    <p class="muted small">Lưu actor, revision và hash; không sao chép payload nhạy cảm vào audit.</p>
    <div class="table-scroll"><table><thead><tr><th>Sự kiện</th><th>Revision</th><th>Actor ID</th><th>Thời điểm UTC</th></tr></thead><tbody>
    @foreach($audits as $event)<tr><td>{{ $event->event }}</td><td>{{ $event->revision }}</td><td>{{ $event->actor_id }}</td><td>{{ $event->created_at->copy()->utc()->format('d/m/Y H:i:s') }}</td></tr>@endforeach
    </tbody></table></div>
</section>
@endsection
