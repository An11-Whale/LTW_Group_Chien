<?php
namespace Modules\AI\Services;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class PdfMarkdown
{
    public function extract(string $path): array
    {
        $result = Process::timeout(90)->run(['pdftotext', '-bbox-layout', '-enc', 'UTF-8', $path, '-']);
        if (!$result->successful()) throw new RuntimeException('Không đọc được cấu trúc PDF.');
        $xml = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', "\u{FFFD}", $result->output());
        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xml, LIBXML_NONET)) throw new RuntimeException('Cấu trúc PDF không hợp lệ.');
        $xpath = new \DOMXPath($dom); $units = []; $escape = app(MarkdownView::class);
        foreach ($xpath->query('//*[local-name()="page"]') as $pageIndex => $page) {
            $blocks = []; $height = (float)$page->getAttribute('height'); $width = (float)$page->getAttribute('width');
            foreach ($xpath->query('.//*[local-name()="block"]', $page) as $block) {
                $lines = [];
                foreach ($xpath->query('./*[local-name()="line"]', $block) as $line) {
                    $words = [];
                    foreach ($xpath->query('./*[local-name()="word"]', $line) as $word) $words[] = $word->textContent;
                    $lines[] = trim(implode(' ', $words));
                }
                $text = trim(implode("\n", $lines));
                if ($text === '') continue;
                $y = (float)$block->getAttribute('yMin');
                if (($y < 0.05*$height || $y > 0.96*$height) && preg_match('/^\d+$|^VOLUME\s+\d+|et\s+al\.\s*:/i', $text)) continue;
                $blocks[] = ['x' => (float)$block->getAttribute('xMin'), 'right' => (float)$block->getAttribute('xMax'),
                    'y' => $y, 'text' => $text, 'lines' => count($lines)];
            }
            $blocks = $this->readingOrder($blocks, $width);
            $segments = [];
            foreach ($blocks as $block) foreach (explode("\n", $block['text']) as $line) {
                $math = $this->uncertain($line);
                $last = count($segments)-1;
                if ($last >= 0 && $segments[$last]['math'] === $math && ($math || $segments[$last]['block'] === $block)) {
                    $segments[$last]['text'] .= "\n".$line; $segments[$last]['lines']++;
                } else $segments[] = ['text' => $line, 'math' => $math, 'lines' => 1, 'block' => $block];
            }
            $markdown = []; $indexed = []; $warnings = [];
            foreach ($segments as $block) {
                $text = $block['text'];
                $wordCount = preg_match_all('/[a-zA-Z]{3,}/', $text);
                if ($block['math']) {
                    $fence = str_repeat(chr(96), 3);
                    $notice = !$warnings ? '> Công thức/ký hiệu trích xuất cần đối chiếu PDF gốc, trang '.($pageIndex+1).".\n\n" : '';
                    $markdown[] = $notice.$fence."text\n".$text."\n".$fence;
                    $warnings[] = 'Có công thức/ký hiệu cần đối chiếu PDF gốc.';
                    continue;
                }
                $text = preg_replace('/-\n(?=\p{Ll})/u', '-', $text);
                $text = preg_replace('/\s+/u', ' ', $text);
                $heading = $block['lines'] <= 2 && mb_strlen($text) < 120 && (
                    preg_match('/^(?:[IVX]{1,7}\.\s+|[A-Z]\.\s+|\d+\)\s+)[\pL]/u', $text)
                    || ($wordCount >= 2 && mb_strtoupper($text) === $text)
                    || preg_match('/^(?:abstract|references|acknowledg(?:e)?ments?|conclusions?)$/i', $text)
                );
                $part = ($heading ? '### ' : '').$escape->plain($text);
                if (preg_match('/^(?:Fig(?:ure)?\.?|Hình)\s+\d+/iu', $text)) {
                    $markdown[] = '[Hình trên trang '.($pageIndex+1).' — xem PDF gốc]'."\n\n".$part;
                } else $markdown[] = $part;
                $indexed[] = $part;
            }
            $empty = !$indexed || mb_strlen(implode('', $indexed)) < 20;
            if ($empty) $warnings[] = 'Trang có ít văn bản có thể tìm kiếm; cần kiểm tra OCR hoặc PDF gốc.';
            $units[] = ['page' => $pageIndex+1, 'section' => 'Trang '.($pageIndex+1),
                'text' => $markdown ? implode("\n\n", $markdown) : '[Không có văn bản trích xuất trên trang này]',
                'index_text' => implode("\n\n", $indexed), 'warnings' => array_values(array_unique($warnings)), 'indexable' => !$empty];
        }
        return $units;
    }
    private function uncertain(string $text): bool
    {
        $words = preg_match_all('/[a-zA-Z]{3,}/', $text);
        $symbols = preg_match_all('/[\p{Sm}\x{0370}-\x{03FF}\x{00B5}\x{FFFD}]/u', $text);
        return str_contains($text, "\u{FFFD}") || ($symbols >= 1 && $words < 3)
            || (bool) preg_match('/^[\s\d().,=+\-\/]+$/u', $text);
    }
    private function readingOrder(array $blocks, float $width): array
    {
        $mid = $width/2; $left = []; $right = []; $wide = [];
        foreach ($blocks as $block) {
            if ($block['x'] < $mid-12 && $block['right'] > $mid+12) $wide[] = $block;
            elseif (($block['x']+$block['right'])/2 < $mid) $left[] = $block;
            else $right[] = $block;
        }
        if (count($left) < 4 || count($right) < 4) return $blocks;
        usort($wide, fn($a,$b) => $a['y'] <=> $b['y']);
        $out = []; $floor = -INF;
        foreach ([...$wide, ['y' => INF]] as $anchor) {
            foreach ([$left, $right] as $column) {
                $band = array_filter($column, fn($b) => $b['y'] >= $floor && $b['y'] < $anchor['y']);
                usort($band, fn($a,$b) => $a['y'] <=> $b['y']);
                array_push($out, ...$band);
            }
            if (is_finite($anchor['y'])) $out[] = $anchor;
            $floor = $anchor['y'];
        }
        return $out;
    }
}
