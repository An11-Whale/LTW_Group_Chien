@extends('knowledge::layout')

@section('content')
<div class="line heading">
    <div><small class="eyebrow">Không gian cá nhân</small><h1>Bản nháp của tôi</h1></div>
    @if ($canCreateArticle)
        <a class="btn" href="{{ route('modules.knowledge.articles.create') }}">＋ Soạn bài</a>
    @endif
</div>
<div class="grid">
    @include('knowledge::partials.sidebar')
    <section class="card content">
        <form class="line search" method="get" action="{{ route('modules.knowledge.index') }}">
            <input type="search" name="q" maxlength="150" aria-label="Tìm trong bản nháp" placeholder="Tìm theo tiêu đề hoặc nội dung…" value="{{ $query ?? '' }}">
            <button class="light">Tìm kiếm</button>
        </form>
        <div class="line section">
            <strong>{{ !empty($query) ? 'Kết quả tìm kiếm' : 'Cây bài viết' }} ({{ count($articles) }})</strong>
            @if (!empty($query)) <a href="{{ route('modules.knowledge.index') }}">Xóa bộ lọc</a> @else <small>Chỉ mình tôi</small> @endif
        </div>
        @forelse ($articles as $article)
            <div class="row" style="padding-inline-start:{{ min(5, $article['depth'] ?? 0) * 16 }}px">
                <div class="symbol" aria-hidden="true">{{ !empty($article['depth']) ? '↳' : '¶' }}</div>
                <div class="grow">
                    <a class="name" href="{{ route('modules.knowledge.articles.show', $article['id']) }}">{{ $article['title'] }}</a>
                    <div><small>{{ $article['topic_name'] }} @isset($article['modified']) · {{ $article['modified'] }} @endisset</small></div>
                </div>
                @if (!empty($article['missing'])) <span class="tag warn">Cần bổ sung nguồn</span> @endif
                <span class="tag">Nháp v{{ $article['version_number'] }}</span>
            </div>
        @empty
            <div class="empty">
                <strong>{{ !empty($query) ? 'Không có kết quả phù hợp.' : 'Không có bài nào.' }}</strong>
                @if ($canCreateArticle && empty($query))
                    <p>{{ empty($parents) ? 'Tạo chủ đề đầu tiên để bắt đầu soạn bài.' : 'Chọn Soạn bài để tạo bản nháp đầu tiên.' }}</p>
                @endif
            </div>
        @endforelse
    </section>
</div>
@endsection
