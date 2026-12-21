@extends('training.layout')
@section('content')
<section class="panel">
    <h2>{{ $snapshot->title }} · Revision {{ $snapshot->revision }}</h2>
    <p>Snapshot chỉ đọc. Muốn dùng lại nội dung, sửa bản nháp hiện tại để tạo revision mới; không ghi đè hoặc xóa bản này.</p>
    @if($snapshot->origin === 'legacy_current')<aside class="notice">Bản hiện tại được chụp khi nâng cấp. Không có dữ liệu để tái dựng các revision cũ hơn.</aside>@endif
    <p class="muted small">SHA-256 {{ $snapshot->payload_hash }}</p>
    <pre>{{ json_encode($snapshot->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    <a href="{{ route($prefix.'show', $record->id) }}">← Về bản nháp hiện tại</a>
</section>
@endsection
