@forelse($documents as $document)
<details class="ai-tree-document">
<summary><span class="ai-tree-label"><span class="ai-tree-file" aria-hidden="true">▤</span><span>{{ $document->title }}</span></span><small>{{ $document->versions->count() }} phiên bản</small></summary>
<ul class="ai-tree-versions">@foreach($document->versions as $version)
<li><div class="ai-tree-version-name"><span class="ai-tree-filetype">{{ strtoupper($version->extension) }}</span><div><strong>Phiên bản {{ $version->number }}</strong><span class="ai-tree-filename">{{ $version->filename }}</span></div>@if($document->current_version_id == $version->id)<span class="ai-badge">Hiện hành</span>@endif</div>
<div class="ai-tree-version-actions"><span class="ai-status {{ $version->status }}">{{ ['pending'=>'Đang chờ','indexing'=>'Đang xử lý','ready'=>'Sẵn sàng','failed'=>'Có lỗi'][$version->status] ?? $version->status }}</span><a href="{{ route('ai.reader', $version) }}">Đọc Markdown</a><a href="{{ route('ai.versions.download', $version) }}" aria-label="Tải {{ $version->filename }}">Tải gốc ↓</a></div></li>
@endforeach</ul></details>
@empty<p class="ai-tree-empty">Thư mục chưa có tài liệu. <a class="ai-link" href="{{ route('ai.collections.show', $collection) }}">Thêm tài liệu</a></p>@endforelse
@if($limited)<p class="ai-tip">Đang hiển thị 100 tài liệu đầu tiên. <a href="{{ route('ai.collections.show', $collection) }}">Mở bộ tài liệu để xem tiếp.</a></p>@endif
