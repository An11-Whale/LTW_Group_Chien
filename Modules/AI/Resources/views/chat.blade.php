@extends('ai::layout')
@inject('markdown', 'Modules\AI\Services\MarkdownView')
@section('ai-content')
<div class="ai-heading"><div><span class="ai-eyebrow">HỎI ĐÁP CÓ TRÍCH DẪN</span><h2>Hỏi {{ $collection->name }}</h2><p>Phạm vi: phiên bản hiện hành của các tài liệu trong bộ này.</p></div><span class="ai-badge">Qwen 2.5 · RAG</span></div>
<div class="ai-chat-layout"><aside class="ai-card"><a class="ai-button secondary" href="{{ route('ai.chat', ['collection'=>$collection, 'new'=>1]) }}">＋ Hội thoại mới</a><h3 class="ai-top">Lịch sử của bạn</h3>@forelse($conversations as $item)<a class="ai-conversation {{ $conversation?->id === $item->id ? 'selected' : '' }}" href="{{ route('ai.chat', ['collection'=>$collection,'conversation'=>$item->id]) }}">{{ $item->title }}<small>{{ $item->updated_at->format('d/m H:i') }}</small></a>@empty<p>Chưa có hội thoại.</p>@endforelse</aside>
<section class="ai-card"><div class="ai-messages" id="ai-messages">
@forelse($messages as $message)<article class="ai-message {{ $message->role }}"><span class="ai-eyebrow">{{ $message->role === 'user' ? 'BẠN' : 'QWEN 2.5' }}</span>
@if($message->role === 'assistant')<div class="ai-markdown">{!! $markdown->render($message->content, $message->citations ?? [], $message->id) !!}</div>@else<p class="ai-pre">{{ $message->content }}</p>@endif
@if($message->citations)<div class="ai-citations"><span class="ai-eyebrow">NGUỒN CHỨNG CỨ</span>@foreach($message->citations as $citation)<details id="citation-{{ $message->id }}-{{ $citation['number'] }}"><summary>[{{ $citation['number'] }}] {{ $citation['title'] }} · v{{ $citation['version'] }} @if($citation['page']) · Trang {{ $citation['page'] }} @elseif($citation['section']) · {{ $citation['section'] }} @endif</summary><blockquote>{{ $citation['quote'] }}</blockquote><a target="_blank" rel="noopener" href="{{ route('ai.sources.show', $citation['chunk_id']) }}">Mở đoạn nguồn ↗</a></details>@endforeach</div>@endif
@if($message->status === 'failed')<span class="ai-status failed">Chưa hoàn tất</span>@endif</article>
@empty<div class="ai-empty"><span>✳</span><h3>Bạn muốn tìm hiểu điều gì?</h3><p>Ví dụ: “Quy trình phê duyệt nghỉ phép gồm những bước nào?”</p><p>Mỗi ý trả lời sẽ kèm nguồn để bạn kiểm tra.</p></div>@endforelse
</div>
@php($pending = $messages->contains('status', 'pending'))
<form class="ai-composer" method="post" action="{{ route('ai.chat.ask', $collection) }}">@csrf
@if($conversation)<input type="hidden" name="conversation_id" value="{{ $conversation->id }}">@endif
<label class="ai-sr-only" for="question">Câu hỏi</label><textarea id="question" name="question" rows="3" maxlength="2000" required placeholder="Đặt câu hỏi về bộ tài liệu…" @disabled($pending)>{{ old('question') }}</textarea><div class="ai-heading"><small>Kiểm tra trích dẫn trước khi sử dụng câu trả lời.</small><button class="ai-button" @disabled($pending)>{{ $pending ? 'Đang xử lý…' : 'Gửi câu hỏi ↑' }}</button></div></form></section></div>
@if($pending)<script>setTimeout(()=>location.reload(),4000)</script>@endif
<script>document.querySelectorAll('.ai-inline-citation').forEach(a=>a.addEventListener('click',()=>{const target=document.getElementById(a.hash.slice(1));if(target)target.open=true}));</script>
@endsection
