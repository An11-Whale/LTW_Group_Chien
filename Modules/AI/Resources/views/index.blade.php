@extends('ai::layout')
@section('ai-content')
<div class="ai-heading"><div><span class="ai-eyebrow">THƯ VIỆN CỦA BẠN</span><h2>Cây tài liệu</h2><p>Mở thư mục để duyệt tài liệu, phiên bản và bản Markdown.</p></div><span class="ai-badge">{{ $collections->total() }} bộ tài liệu</span></div>
<div class="ai-two-col"><div>
<form class="ai-tree-search" method="get" action="{{ route('ai.index') }}"><label class="ai-sr-only" for="tree-search">Tìm bộ tài liệu hoặc tên tài liệu</label><input id="tree-search" name="q" value="{{ request('q') }}" maxlength="150" placeholder="Tìm bộ tài liệu hoặc tên tài liệu…"><button class="ai-button secondary">Tìm</button>@if(request('q'))<a class="ai-link" href="{{ route('ai.index') }}">Xóa lọc</a>@endif</form>
@if($collections->isEmpty())<div class="ai-empty"><span>◇</span><h3>Bắt đầu từ tài liệu của bạn</h3><p>Tạo một bộ tài liệu, tải nguồn lên và đặt câu hỏi đầu tiên.</p></div>@endif
@if($collections->isNotEmpty())<section class="ai-card ai-library-tree" aria-label="Cây thư mục tài liệu">
<div class="ai-tree-root"><strong>▰ Thư viện tài liệu</strong><div><button type="button" class="ai-link" id="tree-expand">Mở tất cả</button><button type="button" class="ai-link" id="tree-collapse">Thu gọn</button></div></div>
@foreach($collections as $item)<details class="ai-tree-collection" data-tree-url="{{ route('ai.collections.tree', $item) }}">
<summary><span class="ai-tree-label"><span class="ai-tree-icon" aria-hidden="true">▰</span><strong>{{ $item->name }}</strong></span><span class="ai-badge">{{ $item->documents_count }} tệp</span></summary>
<div class="ai-tree-collection-actions"><a href="{{ route('ai.collections.show', $item) }}">Quản lý tài liệu</a><a href="{{ route('ai.chat', $item) }}">Hỏi đáp ↗</a><a href="{{ route('ai.graph', $item) }}">Đồ thị</a></div>
<div class="ai-tree-children" data-tree-children><p>Đang tải danh sách tài liệu…</p></div></details>@endforeach
</section><script src="/assets/ai/tree.js" defer></script>@endif
<div class="ai-pagination">{{ $collections->links() }}</div>
</div><aside class="ai-card"><h3>Tạo bộ tài liệu</h3><p>Phân quyền độc lập cho từng bộ tài liệu.</p><form method="post" action="{{ route('ai.collections.store') }}">@csrf<label>Tên bộ tài liệu<input name="name" maxlength="150" required placeholder="Ví dụ: Quy trình nhân sự"></label><label>Mô tả<textarea name="description" maxlength="2000" rows="4" placeholder="Phạm vi nội dung…"></textarea></label><button class="ai-button">Tạo bộ tài liệu</button></form><div class="ai-tip">Câu trả lời chỉ sử dụng tài liệu trong bộ được chọn và có liên kết về nguồn.</div></aside></div>
@endsection
