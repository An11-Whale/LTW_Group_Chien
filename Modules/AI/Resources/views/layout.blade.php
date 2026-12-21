@extends('layout')
@section('title', 'AI · Không gian tri thức | ERP Core')
@section('content')
<link rel="stylesheet" href="/assets/ai/ai.css">
<section class="ai">
    <header class="ai-hero"><div><span class="ai-eyebrow">ERP CORE / KNOWLEDGE WORKSPACE</span><h1>Tri thức kết nối.<br>Câu trả lời có căn cứ.</h1><p>Tài liệu, quan hệ và trợ lý Qwen 2.5 trong cùng một không gian.</p></div><span class="ai-mark" aria-hidden="true">✳</span></header>
    <nav class="ai-nav">
        <a class="{{ request()->routeIs('ai.index') ? 'active' : '' }}" href="{{ route('ai.index') }}">Bộ tài liệu</a>
        <a href="{{ route('modules.ai.examples.index') }}">Thực hành có chú thích</a>
        @isset($collection)
        <a class="{{ request()->routeIs('ai.collections.show') ? 'active' : '' }}" href="{{ route('ai.collections.show', $collection) }}">{{ $collection->name }}</a>
        <a class="{{ request()->routeIs('ai.chat*') ? 'active' : '' }}" href="{{ route('ai.chat', $collection) }}">Hỏi đáp</a>
        <a class="{{ request()->routeIs('ai.graph') ? 'active' : '' }}" href="{{ route('ai.graph', $collection) }}">Đồ thị tri thức</a>
        @endisset
        @if(auth()->user()->is_super_admin)<a class="{{ request()->routeIs('ai.settings') ? 'active' : '' }}" href="{{ route('ai.settings') }}">Cấu hình AI</a>@endif
    </nav>
    @if(session('status'))<div class="ai-notice" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="ai-notice ai-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @yield('ai-content')
</section>
@endsection
