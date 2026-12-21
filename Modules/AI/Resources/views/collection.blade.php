@extends('ai::layout')
@section('ai-content')
<div class="ai-heading"><div><span class="ai-eyebrow">NGUỒN TRI THỨC</span><h2>{{ $collection->name }}</h2><p>{{ $collection->description }}</p></div><a class="ai-button" href="{{ route('ai.chat', $collection) }}">Hỏi tài liệu ↗</a></div>
<div class="ai-two-col"><div>
@forelse($documents as $document)
<article class="ai-card ai-document"><div class="ai-heading"><h3>{{ $document->title }}</h3>@if($canManage)<form method="post" action="{{ route('ai.documents.destroy', $document) }}" onsubmit="return confirm('Xóa toàn bộ tài liệu và các phiên bản?')">@csrf @method('DELETE')<button class="ai-link ai-danger">Xóa tài liệu</button></form>@endif</div>
@foreach($document->versions as $version)
<div class="ai-version"><div><strong>v{{ $version->number }}</strong> @if($document->current_version_id == $version->id)<span class="ai-badge">Đang sử dụng</span>@endif <span class="ai-status {{ $version->status }}">{{ ['pending'=>'Đang chờ','indexing'=>'Đang xử lý','ready'=>'Sẵn sàng','failed'=>'Có lỗi'][$version->status] ?? $version->status }}</span><p>{{ $version->filename }} · {{ $version->chunk_count }} đoạn · {{ $version->created_at->format('d/m H:i') }}</p>
@if($version->error)<p class="ai-danger">{{ $version->error }}</p>@endif
@if($version->status === 'ready')<p>Đồ thị: {{ ['pending'=>'Đang chờ trích xuất','indexing'=>'Đang trích xuất','ready'=>'Đã xử lý','failed'=>'Cần thử lại'][$version->graph_status] ?? $version->graph_status }} @if($version->graph_status === 'ready')<small>(tối đa {{ config('ai.graph_extract_chunks') }} đoạn đầu cho quan hệ AI)</small>@endif</p>@endif
@if($version->graph_error)<p>{{ $version->graph_error }}</p>@endif</div>
<div class="ai-actions"><a href="{{ route('ai.reader', $version) }}">Đọc Markdown</a><a href="{{ route('ai.versions.download', $version) }}">Tải nguồn</a>
@if($canManage && $version->status === 'failed')<form method="post" action="{{ route('ai.versions.retry', $version) }}">@csrf<button class="ai-link">Thử lại</button></form>@endif
@if($canManage && $version->graph_status === 'failed' && $version->status === 'ready')<form method="post" action="{{ route('ai.versions.retry', $version) }}">@csrf<input type="hidden" name="graph" value="1"><button class="ai-link">Thử lại đồ thị</button></form>@endif</div></div>
@endforeach
@if($canManage)<details><summary>Cập nhật tài liệu</summary><form method="post" enctype="multipart/form-data" action="{{ route('ai.documents.upload', $collection) }}">@csrf<input type="hidden" name="document_id" value="{{ $document->id }}"><label>File phiên bản mới<input type="file" name="file" accept=".pdf,.docx,.txt,.md" required></label><button class="ai-button secondary">Tải phiên bản mới</button></form><form class="ai-top" method="post" action="{{ route('ai.documents.reindex', $document) }}">@csrf<button class="ai-link">Lập chỉ mục lại từ file mới nhất</button></form></details>@endif
</article>
@empty<div class="ai-empty"><span>▧</span><h3>Chưa có tài liệu</h3><p>Tải file đầu tiên để tạo nguồn cho hỏi đáp và đồ thị.</p></div>@endforelse
{{ $documents->links() }}
</div><aside>
@if($canManage)<section class="ai-card"><h3>Thêm tài liệu</h3><p>PDF có văn bản, DOCX, TXT hoặc Markdown. Tối đa 20 MB/file.</p><form method="post" enctype="multipart/form-data" action="{{ route('ai.documents.upload', $collection) }}">@csrf<label>Tên tài liệu<input name="title" maxlength="200" placeholder="Mặc định dùng tên file"></label><label>Chọn file<input type="file" name="file" accept=".pdf,.docx,.txt,.md" required></label><button class="ai-button">Tải lên & lập chỉ mục</button></form><p class="ai-tip">PDF scan cần OCR trước khi nhập. Phiên bản hiện hành tiếp tục được dùng trong lúc xử lý bản mới.</p></section>
<section class="ai-card ai-top"><h3>Người được đọc</h3><p>Chủ sở hữu và Super Admin luôn có quyền quản lý. Người được chia sẻ chỉ có quyền đọc và hỏi đáp.</p><form method="post" action="{{ route('ai.collections.share', $collection) }}">@csrf<label>Email tài khoản đã có<textarea name="emails" rows="4" placeholder="a@company.com, b@company.com">{{ implode(', ', $members) }}</textarea></label><button class="ai-button secondary">Lưu quyền truy cập</button></form></section>@else<section class="ai-card"><h3>Quyền đọc</h3><p>Bạn có thể xem tài liệu, đồ thị và hỏi đáp. Liên hệ chủ bộ tài liệu để thêm hoặc cập nhật nguồn.</p></section>@endif
</aside></div>
@if($documents->getCollection()->flatMap->versions->contains(fn($v) => in_array($v->status, ['pending','indexing']) || ($v->status === 'ready' && in_array($v->graph_status, ['pending','indexing']))))
<script>setTimeout(()=>{const dirty=[...document.querySelectorAll('input:not([type=hidden]),textarea')].some(e=>e.type==='file'?e.files.length:e.value!==e.defaultValue);if(!dirty&&!document.querySelector('input:focus,textarea:focus'))location.reload()},15000)</script>
@endif
@endsection
