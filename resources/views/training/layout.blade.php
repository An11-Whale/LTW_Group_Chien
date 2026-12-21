<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metadata['label'] }} · Thực hành ERP.Core</title>
    {{-- Local assets: vùng thực hành không tải script/font từ CDN. --}}
    <link rel="stylesheet" href="{{ asset('assets/training/examples.css') }}">
    <script src="{{ asset('assets/training/examples.js') }}" defer></script>
</head>
<body>
<header class="topbar"><a href="/">ERP<span>.CORE</span></a><span>Không gian thực hành</span>
    <form action="{{ route('logout') }}" method="post">@csrf<button class="link">Đăng xuất</button></form>
</header>
<main>
    <nav class="breadcrumbs"><a href="/">Ứng dụng</a><span>/</span>
        <a href="{{ route($prefix.'index') }}">{{ $metadata['label'] }}</a>
        @if($module === 'AI')<a href="{{ route('ai.index') }}">Mở RAG hiện có ↗</a>@endif
    </nav>
    <header class="hero"><span class="eyebrow">{{ $module }} / VÍ DỤ CÓ CHÚ THÍCH</span>
        <h1>{{ $workflow->title() }}</h1>
        <p>Truy vết {{ $workflow->requirement() }} · Dữ liệu của riêng bạn · Kiểm tra nền có phiên bản</p>
    </header>
    <aside class="notice">Vùng thực hành riêng. Kết quả “Đạt kiểm tra mẫu” không phải phê duyệt, model AI đã huấn luyện hay chứng từ đã ghi vào hệ thống nghiệp vụ.</aside>
    <nav class="docs">
        <a href="{{ route($prefix.'guide', 'examples') }}" target="_blank" rel="noopener">Đọc cách làm mẫu ↗</a>
        <a href="{{ route($prefix.'guide', 'requirements') }}" target="_blank" rel="noopener">Yêu cầu phân hệ ↗</a>
        <a href="{{ route($prefix.'guide', 'technical') }}" target="_blank" rel="noopener">Quy trình kỹ thuật ↗</a>
        <a href="{{ route($prefix.'guide', 'ai') }}" target="_blank" rel="noopener">Chuẩn tự build model ↗</a>
    </nav>
    @if(session('status'))<div class="success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="error" role="alert"><strong>Dữ liệu chưa hợp lệ</strong>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer>SV làm trên fork; chỉ Leader tích hợp repo gốc. Validator mẫu không thay thế hai task AI và toàn bộ RQ của phân hệ.</footer>
</body>
</html>
