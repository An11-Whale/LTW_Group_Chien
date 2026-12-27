<div class="sources" id="vault" @if (empty($problem) && Route::has('modules.knowledge.attachments.store')) data-url="{{ route('modules.knowledge.attachments.store') }}" @endif>
    <strong>Tệp đính kèm riêng</strong>
    @if (!empty($problem))
        <p class="error">{{ $problem }}</p>
    @else
        <div id="versions">
            @foreach ($attachments ?? [] as $file)
                <label class="check" data-attachment="{{ $file->attachment_id }}">
                    <input type="checkbox" name="files[]" value="{{ $file->id }}" @checked(in_array($file->id, $selected))>
                    <span>{{ $file->filename }} · v{{ $file->revision }}</span>
                </label>
            @endforeach
        </div>
        <label for="target">Tạo mới hoặc cập nhật tệp</label>
        <select id="target">
            <option value="">Tệp mới</option>
            @foreach ($attachments ?? [] as $file)
                @if ($file->revision == $file->latest)
                    <option value="{{ $file->attachment_id }}" data-base="{{ $file->latest }}">#{{ $file->attachment_id }} · {{ $file->filename }} (v{{ $file->latest }})</option>
                @endif
            @endforeach
        </select>
        <input id="file" type="file" aria-label="Chọn tệp riêng" accept=".md,.txt,.pdf,.docx,.png,.jpg,.jpeg">
        <small>TXT, MD, PDF, DOCX, PNG, JPEG · Tối đa 1 MiB. Chỉ bạn có thể mở tệp đã tải lên.</small>
        <div><button class="light" type="button" id="upload">Tải lên và gắn</button></div>
        <details id="revoke-panel" hidden>
            <summary>Thu hồi cả tài liệu đã chọn</summary>
            <p>Tất cả phiên bản sẽ ngừng truy cập trên mọi bài viết.</p>
            <input id="why" maxlength="200" aria-label="Lý do thu hồi" placeholder="Lý do thu hồi">
            <button type="button" id="revoke" class="danger">Xác nhận thu hồi</button>
        </details>
        <div id="feedback" role="status"></div>
    @endif
    @foreach (array_diff($selected, array_keys($attachments ?? [])) as $missing)
        <label class="check warn"><input type="checkbox" name="files[]" value="{{ $missing }}" checked>
            Nguồn không khả dụng. Bỏ chọn để gỡ khỏi phiên bản mới.</label>
    @endforeach
</div>
