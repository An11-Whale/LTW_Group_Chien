@extends('knowledge::layout')

@section('content')
<div class="line heading">
    <a href="{{ route('modules.knowledge.index') }}">← Bản nháp của tôi</a>
    @isset($article['versions'])
        <a class="btn" href="{{ route('modules.knowledge.articles.edit', $article['id']) }}">Sửa bản mới nhất</a>
    @endisset
</div>
<article class="card reading">
    <div class="line">
        <div><span class="tag">Nháp v{{ $article['version_number'] }}</span> · {{ $article['topic_name'] }}
        @if (!empty($article['parent_title'])) /
            <a href="{{ route('modules.knowledge.articles.show', $article['parent_id']) }}">{{ $article['parent_title'] }}</a>
        @endif</div>
        @if (!empty($article['proposal'])) <span class="tag">Từ đề nghị AI · Đã xác nhận</span> @endif
    </div>
    <h1>{{ $article['title'] }}</h1>
    @isset($article['html'])
        <p><small>Phụ trách {{ $article['responsible'] }} · {{ $article['modified'] }}</small></p>
        <nav class="line history" aria-label="Lịch sử phiên bản">
            <strong>Phiên bản</strong>
            @foreach ($article['versions'] as $v)
                <a @if ($v == $article['version_number']) aria-current="page" @endif href="{{ route('modules.knowledge.articles.show', ['article'=>$article['id'], 'v'=>$v]) }}">v{{ $v }}</a>
            @endforeach
            @if ($article['reason']) <small>{{ $article['reason'] }}</small> @endif
        </nav>
        @include('knowledge::articles.render')
    @endisset
    <details><summary>Markdown gốc</summary><pre>{{ $article['content'] }}</pre></details>
</article>
@endsection
