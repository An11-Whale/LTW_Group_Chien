<?php
namespace Modules\AI\Services;
use Modules\AI\Models\{DocumentVersion, Document};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MarkdownDocument
{
    public function prepare(DocumentVersion $version): array
    {
        $source = storage_path('app/private/'.$version->path);
        if (!is_file($source) || !hash_equals($version->sha256, hash_file('sha256', $source))) {
            throw new RuntimeException('File nguồn không tồn tại hoặc checksum đã thay đổi.');
        }
        $units = app(DocumentExtractor::class)->extract($version);
        $warnings = [];
        foreach ($units as $unit) foreach ($unit['warnings'] ?? [] as $warning) {
            $warnings[] = ($unit['page'] ? 'Trang '.$unit['page'].': ' : '').$warning;
        }
        $formatter = app(MarkdownView::class);
        $markdown = '# '.$formatter->plain($version->document->title)."\n\n"
            .'Nguồn: '.$formatter->plain($version->filename)."\n\n"
            .'- Phiên bản: '.$version->number."\n"
            .'- SHA-256: '.$version->sha256."\n"
            .'- Bộ parse: Structured Markdown v2'."\n\n";
        foreach ($units as $unit) {
            if ($unit['page']) $markdown .= '## Trang '.$unit['page']."\n\n";
            $markdown .= $unit['text']."\n\n";
        }
        DB::transaction(function () use ($version, $units, $markdown, $warnings) {
            if (!Document::lockForUpdate()->find($version->document_id)) throw new RuntimeException('Tài liệu đã bị xóa.');
            $locked = DocumentVersion::lockForUpdate()->findOrFail($version->id);
            $relative = 'ai/'.$version->document->collection_id.'/markdown/v'.$version->id.'.md';
            $path = storage_path('app/private/'.$relative);
            if (!is_dir(dirname($path))) mkdir(dirname($path), 0770, true);
            foreach ([$path => $markdown, $path.'.json' => json_encode($units, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)] as $file => $content) {
                $temp = $file.'.'.Str::uuid().'.tmp';
                if (file_put_contents($temp, $content, LOCK_EX) === false || !rename($temp, $file)) {
                    @unlink($temp); throw new RuntimeException('Không lưu được bản Markdown.');
                }
            }
            $locked->update(['markdown_path' => $relative, 'markdown_status' => 'ready',
                'markdown_error' => null, 'parser_version' => 'structured-markdown-v2', 'parse_warnings' => $warnings]);
        });
        return $units;
    }
    public function available(DocumentVersion $version): bool
    {
        return $version->markdown_status === 'ready' && $version->markdown_path &&
            is_file(storage_path('app/private/'.$version->markdown_path.'.json'));
    }
    public function units(DocumentVersion $version): array
    {
        if (!$this->available($version)) return [];
        return json_decode(file_get_contents(storage_path('app/private/'.$version->markdown_path.'.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
