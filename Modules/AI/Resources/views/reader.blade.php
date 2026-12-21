@extends('ai::layout')
@inject('markdown', 'Modules\AI\Services\MarkdownView')
@section('ai-content')
<div class="ai-heading"><div><span class="ai-eyebrow">TRÌNH ĐỌC MARKDOWN</span><h2>{{ $version->document->title }}</h2><p>{{ $version->filename }} · Phiên bản {{ $version->number }}</p></div><div class="ai-actions"><a href="{{ route('ai.versions.download', $version) }}">Tải file gốc ↓</a>@if($units)<a href="{{ route('ai.markdown.download', $version) }}">Tải Markdown ↓</a>@endif</div></div>
@if($version->document->current_version_id != $version->id)<div class="ai-notice">Đây là phiên bản lịch sử hoặc đang xử lý. RAG chỉ dùng phiên bản hiện hành đã sẵn sàng.</div>@endif
@if($warnings)<details class="ai-card ai-reader-warnings"><summary>Cần đối chiếu nguồn · {{ count($warnings) }} lưu ý</summary><ul>@foreach($warnings as $warning)<li>{{ $warning }}</li>@endforeach</ul></details>@endif
@if(!$units)
<div class="ai-empty"><span>▤</span>@if($version->markdown_status === 'failed')<h3>Chưa tạo được bản Markdown</h3><p>{{ $version->markdown_error }}</p><form method="post" action="{{ route('ai.markdown.retry', $version) }}">@csrf<button class="ai-button secondary">Thử chuyển đổi lại</button></form>@else<h3>Đang chuyển tài liệu sang Markdown</h3><p>Tác vụ xử lý nền giữ nguyên file gốc và các trích dẫn đang có.</p><script>setTimeout(()=>location.reload(),5000)</script>@endif</div>
@else<div class="ai-reader-layout"><aside class="ai-card ai-reader-toc"><h3>Mục lục</h3>@foreach($units as $i=>$unit)<a href="#{{ $unit['page'] ? 'page-'.$unit['page'] : 'section-'.$i }}">{{ $unit['page'] ? 'Trang '.$unit['page'] : ($unit['section'] ?: 'Mục '.($i+1)) }}</a>@endforeach</aside>
<article class="ai-card ai-reader-document">
@foreach($units as $i=>$unit)<section class="ai-reader-page" id="{{ $unit['page'] ? 'page-'.$unit['page'] : 'section-'.$i }}">
<div class="ai-reader-page-heading"><span>{{ $unit['page'] ? 'TRANG '.$unit['page'] : ($unit['section'] ?: 'NỘI DUNG') }}</span>@if($version->extension === 'pdf')<a target="_blank" rel="noopener" href="{{ route('ai.pdf.preview', $version) }}#page={{ $unit['page'] }}">Đối chiếu PDF ↗</a>@endif</div>
<div class="ai-markdown">{!! $markdown->render($unit['text']) !!}</div>
<details class="ai-markdown-raw"><summary>Xem Markdown nguồn</summary><pre><code>{{ $unit['text'] }}</code></pre></details></section>@endforeach
<p class="ai-tip">SHA-256 file: {{ $version->sha256 }}</p>
</article></div>@endif
@endsection
