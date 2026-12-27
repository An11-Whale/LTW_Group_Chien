@extends('knowledge::layout')

@section('content')
@php
    $draft = $draft ?? [];
    $editing = !empty($draft);
    $selected = old('files', session()->hasOldInput() ? [] : ($draft['files'] ?? []));
    $selected = is_array($selected) ? array_filter($selected, 'is_numeric') : [];
    $field = function ($name, $default = '') {
        $value = old($name, $default);
        return is_scalar($value) ? $value : '';
    };
@endphp
<div class="line heading">
    <div><a href="{{ route('modules.knowledge.index') }}">← Bản nháp của tôi</a>
        <h1>{{ $editing ? 'Chỉnh sửa bản nháp' : 'Soạn bài nháp' }}</h1></div>
    <span class="tag">Phụ trách · {{ auth()->user()->email }}</span>
</div>
@if (empty($topics))
    <p class="error" role="alert">Chưa có chủ đề khả dụng. Hãy tạo chủ đề hoặc liên hệ người quản lý.</p>
@endif
<form id="editor" method="post"
    data-preview="{{ $editing ? route('modules.knowledge.articles.editPreview', $draft['id']) : route('modules.knowledge.articles.preview') }}"
    action="{{ $editing ? route('modules.knowledge.articles.update', $draft['id']) : route('modules.knowledge.articles.store') }}">
    @csrf
    @include('knowledge::partials.request-key', ['newKey' => $idempotencyKey])
    @if ($errors->any())
        <div class="error" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="grid">
        <section class="card content">
            <div class="pair">
                <div>
                    <label for="topic_id">Chủ đề</label>
                    <select id="topic_id" name="topic_id" required>
                        @foreach ($topics as $topic)
                            @if (!$editing || $topic['id'] == $draft['topic_id'])
                                <option value="{{ $topic['id'] }}" @selected($field('topic_id', $draft['topic_id'] ?? '') == $topic['id'])>{{ $topic['name'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="parent_id">Bài cha</label>
                    <select id="parent_id" name="parent_id">
                        <option value="">Bài gốc</option>
                        @foreach ($choices ?? [] as $row)
                            @if ($row['id'] != ($draft['id'] ?? null))
                                <option data-topic="{{ $row['topic_id'] }}" value="{{ $row['id'] }}"
                                    @selected($field('parent_id', $draft['parent_id'] ?? '') == $row['id'])>{{ $row['title'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
            <label for="title">Tiêu đề</label>
            <input id="title" name="title" value="{{ $field('title', $draft['title'] ?? '') }}" maxlength="200" placeholder="Đặt tên cho bài viết" required>
            <label for="content">Nội dung <small>· Markdown</small></label>
            <div class="tools">
                @foreach (['heading'=>'Đề mục','bullet'=>'Danh sách','number'=>'1. Các bước','table'=>'Bảng','sample'=>'Ví dụ','link'=>'Liên kết'] as $tool=>$name)
                    <button type="button" data-tool="{{ $tool }}">{{ $name }}</button>
                @endforeach
            </div>
            <textarea id="content" name="content" rows="13" maxlength="50000" placeholder="Bắt đầu viết hoặc chọn công cụ ở trên…" required>{{ $field('content', $draft['content'] ?? '') }}</textarea>
            @if ($editing)
                <input type="hidden" name="base" value="{{ $field('base', $draft['version_number']) }}">
                <label for="reason">Lý do cập nhật từ v{{ $draft['version_number'] }}</label>
                <input id="reason" name="reason" value="{{ $field('reason') }}" maxlength="300" required>
            @endif
            <div class="line actions">
                <button @disabled(empty($topics))>{{ $editing ? 'Lưu phiên bản mới' : 'Lưu bản nháp' }}</button>
                <button type="button" class="light" id="preview" @disabled(empty($topics))>Xem trước và kiểm tra</button>
            </div>
            <div id="issue" class="error" role="alert" hidden></div>
        </section>
        <aside class="card side">
            <h3>Nguồn tham khảo</h3>
            @if (config('knowledge.drafts.require_sources'))
                <small>Thiếu nguồn vẫn lưu được. Bài sẽ được đánh dấu cần bổ sung.</small>
            @endif
            <label for="references">Liên kết</label>
            <textarea rows="3" name="references" id="references" maxlength="8000" placeholder="https://…&#10;Mỗi dòng một địa chỉ">{{ $field('references', implode("\n", $draft['references'] ?? [])) }}</textarea>
            <small>Dùng HTTP(S) hoặc đường dẫn nội bộ như /modules/knowledge/articles/1.</small>
            @include('knowledge::articles.files')
        </aside>
    </div>
</form>
<dialog id="result" aria-label="Xem trước bài viết">
    <div class="line"><small class="eyebrow">Xem trước · Chưa lưu</small>
        <button type="button" class="light" onclick="this.closest('dialog').close()">Quay lại soạn</button>
    </div>
    <div id="rendered"></div>
</dialog>
@include('knowledge::articles.script')
@endsection
