<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Kiến thức · ERP.Core</title>
    @include('knowledge::partials.styles')
</head>
<body>
<header>
    <a class="brand" href="{{ route('modules.knowledge.index') }}">
        <svg width="34" height="34" viewBox="0 0 36 36" aria-hidden="true"><rect width="36" height="36" rx="10" fill="#116657"/><path d="M7 10Q13 9 18 13Q23 9 29 10V25Q23 24 18 27Q13 24 7 25ZM18 13V27" fill="none" stroke="#fff" stroke-linejoin="round" stroke-width="2"/></svg>
        ERP.Core <span> / </span> Kiến thức
    </a>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <span>{{ auth()->user()->email }}</span>
        <button class="light">Đăng xuất</button>
    </form>
</header>
<main>
    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @yield('content')
</main>
</body>
</html>
