@extends('ai::layout')
@inject('markdown', 'Modules\AI\Services\MarkdownView')
@php($collection = $chunk->version->document->collection)
@section('ai-content')
<div class="ai-heading"><div><span class="ai-eyebrow">CHỨNG CỨ GỐC</span><h2>{{ $chunk->version->document->title }}</h2><p>Phiên bản {{ $chunk->version->number }} · @if($chunk->page) Trang {{ $chunk->page }} · @endif {{ $chunk->section }} · Đoạn {{ $chunk->position + 1 }}</p></div><a class="ai-button secondary" href="{{ route('ai.versions.download', $chunk->version) }}">Tải file nguồn ↓</a></div>
@if($chunk->version->document->current_version_id != $chunk->version_id)<div class="ai-notice">Đây là phiên bản lịch sử, không được sử dụng cho câu trả lời mới.</div>@endif
<div class="ai-source-tools"><a class="ai-button secondary" href="{{ route('ai.reader', $chunk->version) }}{{ $chunk->page ? '#page-'.$chunk->page : '' }}">Đọc cả tài liệu bằng Markdown</a>@if($chunk->version->extension === 'pdf')<a class="ai-link" target="_blank" rel="noopener" href="{{ route('ai.pdf.preview', $chunk->version) }}#page={{ $chunk->page ?: 1 }}">Đối chiếu PDF gốc ↗</a>@endif</div>
@if($chunk->format !== 'markdown')<div class="ai-notice">Đoạn này dùng bộ trích xuất cũ. Mở bản Markdown để xem đúng thứ tự đọc; lập chỉ mục lại để RAG dùng nội dung mới.</div>@endif
<div class="ai-card"><div class="ai-markdown">{!! $markdown->render($chunk->format === 'markdown' ? $chunk->content : $markdown->plain(preg_replace('/[ \t]{2,}/', ' ', $chunk->content))) !!}</div><details class="ai-markdown-raw"><summary>Xem nội dung trích xuất</summary><pre><code>{{ $chunk->content }}</code></pre></details><p class="ai-tip">SHA-256 file: {{ $chunk->version->sha256 }}</p></div>
@endsection
