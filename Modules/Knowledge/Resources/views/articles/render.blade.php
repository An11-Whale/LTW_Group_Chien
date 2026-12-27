<div class="prose">{!! $article['html'] !!}</div>
<section class="sources">
    <div class="line"><h3>Nguồn và liên kết</h3>
        @if ($article['missing']) <span class="tag warn">Cần bổ sung nguồn</span> @endif
    </div>
    @if ($article['unavailable'])
        <p class="error">{{ $article['problem'] ?? 'Có nguồn đã thu hồi hoặc không còn quyền truy cập. Hãy kiểm tra và cập nhật bài.' }}</p>
    @endif
    @if (!$article['attachments'] && !$article['checked']) <small>Chưa có nguồn khả dụng.</small> @endif
    @foreach ($article['attachments'] as $file)
        <div class="row">
            <a class="grow" href="{{ route('modules.knowledge.attachments.download', $file->id) }}">{{ $file->filename }} · v{{ $file->revision }}</a>
            <small>{{ number_format($file->bytes / 1024, 1, ',', '.') }} KiB · Riêng tư</small>
            @if ($file->revision != $file->latest) <span class="tag warn">Đã có v{{ $file->latest }}</span> @endif
        </div>
        @foreach ($article['spans'] ?? [] as $span)
            @if ($span['version_id'] == $file->id)
                <small>Trích dẫn từ ký tự {{ $span['start'] + 1 }} đến {{ $span['end'] }}.</small>
            @endif
        @endforeach
    @endforeach
    @foreach ($article['checked'] as $link)
        @if ($link['url'])
            <div class="row">
                <a class="grow" href="{{ $link['url'] }}" target="_blank" rel="noreferrer noopener">{{ $link['url'] }} ↗</a>
                <small>{{ $link['external'] ? 'Đúng định dạng · Mở để kiểm tra đích' : 'Đã kiểm tra quyền' }}</small>
            </div>
        @endif
    @endforeach
</section>
