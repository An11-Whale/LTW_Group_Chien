<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Ký hồ sơ: {{ $document->document_name ?? $document->title ?? 'Tài liệu' }}</title>
    <style>
        body { font-family: sans-serif; max-width: 900px; margin: 24px auto; padding: 0 16px; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .actions { display: flex; gap: 12px; margin-top: 12px; }
        button { padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .btn-sign { background: #16a34a; color: #fff; }
        .btn-reject { background: #dc2626; color: #fff; }
        textarea { width: 100%; padding: 8px; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>{{ $document->document_name ?? $document->title ?? 'Hồ sơ cần ký' }}</h2>
        <p><strong>Checksum (SHA-256):</strong> <code>{{ $checksum }}</code></p>
        <p><strong>Trạng thái lượt ký của bạn:</strong> {{ $signer->signing_status ?? $signer->status }}</p>
    </div>

    <div class="card">
        <h3>Quyết định của bạn</h3>
        <form method="POST" action="/modules/sign/documents/{{ $document->id }}/sign">
            @csrf
            <input type="hidden" name="checksum" value="{{ $checksum }}">
            <label>Ghi chú ký (tùy chọn):</label>
            <textarea name="signature_note" rows="2" placeholder="Nhập ghi chú xác nhận..."></textarea>
            <div class="actions">
                <button type="submit" class="btn-sign">Xác nhận ký</button>
            </div>
        </form>

        <hr style="margin: 20px 0;">

        <form method="POST" action="/modules/sign/documents/{{ $document->id }}/reject">
            @csrf
            <input type="hidden" name="checksum" value="{{ $checksum }}">
            <label>Lý do từ chối (bắt buộc nếu từ chối):</label>
            <textarea name="reason" rows="3" required placeholder="Nhập lý do từ chối ký..."></textarea>
            <div class="actions">
                <button type="submit" class="btn-reject">Từ chối ký</button>
            </div>
        </form>
    </div>
</body>
</html>
