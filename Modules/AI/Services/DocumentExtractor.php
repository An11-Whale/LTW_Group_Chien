<?php
namespace Modules\AI\Services;

use Illuminate\Support\Facades\Process;
use Modules\AI\Models\DocumentVersion;
use RuntimeException;
use ZipArchive;

class DocumentExtractor
{
    public function extract(DocumentVersion $version): array
    {
        $path = storage_path('app/private/'.$version->path);
        if ($version->extension === 'pdf') {
            $units = app(PdfMarkdown::class)->extract($path);
        } elseif ($version->extension === 'docx') {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true) throw new RuntimeException('DOCX không hợp lệ.');
            $stat = $zip->statName('word/document.xml');
            if (!$stat || $stat['size'] > 15000000) { $zip->close(); throw new RuntimeException('Nội dung DOCX quá lớn.'); }
            $xml = $zip->getFromName('word/document.xml'); $zip->close();
            $dom = new \DOMDocument();
            $ok = @$dom->loadXML($xml, LIBXML_NONET);
            if (!$ok || $dom->doctype) throw new RuntimeException('Không đọc được nội dung DOCX.');
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $units = [];
            $paragraph = 0; $table = 0; $formatter = app(MarkdownView::class);
            foreach ($xpath->query('//w:body/*') as $p) {
                if ($p->localName === 'tbl') {
                    $rows = [];
                    foreach ($xpath->query('./w:tr', $p) as $row) {
                        $cells = [];
                        foreach ($xpath->query('./w:tc', $row) as $cell) {
                            $values = [];
                            foreach ($xpath->query('.//w:t', $cell) as $node) $values[] = $node->textContent;
                            $cells[] = str_replace('|', '\|', $formatter->plain(implode(' ', $values)));
                        }
                        $rows[] = $cells;
                    }
                    if (!$rows) continue;
                    $columns = max(array_map('count', $rows));
                    $hasHeader = $xpath->query('./w:tr[1]/w:trPr/w:tblHeader', $p)->length > 0;
                    $header = $hasHeader ? array_shift($rows) : array_map(fn($n) => 'Cột '.$n, range(1, $columns));
                    $lines = ['| '.implode(' | ', array_pad($header, $columns, '')).' |',
                        '| '.implode(' | ', array_fill(0, $columns, '---')).' |'];
                    foreach ($rows as $row) $lines[] = '| '.implode(' | ', array_pad($row, $columns, '')).' |';
                    $units[] = ['page' => null, 'section' => 'Bảng '.(++$table), 'text' => implode("\n", $lines)];
                    continue;
                }
                if ($p->localName !== 'p') continue;
                $paragraph++;
                $parts = [];
                foreach ($xpath->query('.//w:t', $p) as $node) $parts[] = $node->textContent;
                $text = $formatter->plain(implode('', $parts));
                $style = $xpath->evaluate('string(./w:pPr/w:pStyle/@w:val)', $p);
                $section = 'Đoạn '.$paragraph;
                if (preg_match('/^Heading([1-6])$/i', $style, $match)) {
                    $section = mb_substr(implode('', $parts), 0, 200);
                    $text = str_repeat('#', (int)$match[1]).' '.$text;
                } elseif ($xpath->query('./w:pPr/w:numPr', $p)->length) $text = '- '.$text;
                if (trim($text) !== '') $units[] = ['page' => null, 'section' => $section, 'text' => $text];
            }
        } else {
            $text = file_get_contents($path);
            if (!mb_check_encoding($text, 'UTF-8')) throw new RuntimeException('TXT/Markdown cần mã hóa UTF-8.');
            $units = []; $section = null; $buffer = ''; $fenced = false;
            foreach (preg_split('/\R/u', $text) as $line) {
                if (preg_match('/^\s*(?:\x60{3,}|~{3,})/', $line)) $fenced = !$fenced;
                if (!$fenced && preg_match('/^#{1,6}\s+(.+)$/u', $line, $m)) {
                    if (trim($buffer) !== '') $units[] = ['page' => null, 'section' => $section, 'text' => $buffer];
                    $buffer = ''; $section = mb_substr($m[1], 0, 200);
                }
                $buffer .= $line."\n";
            }
            if (trim($buffer) !== '') $units[] = ['page' => null, 'section' => $section, 'text' => $buffer];
        }
        $chars = array_sum(array_map(fn ($u) => ($u['indexable'] ?? true) ? mb_strlen($u['index_text'] ?? $u['text']) : 0, $units));
        if ($chars < 20) throw new RuntimeException('Không đủ văn bản để lập chỉ mục. PDF scan cần OCR trước khi nhập.');
        if ($chars > config('ai.max_extracted_chars')) throw new RuntimeException('Tài liệu vượt giới hạn văn bản trích xuất.');
        return $units;
    }
    public function chunks(array $units): array
    {
        $out = []; $size = config('ai.chunk_chars'); $overlap = config('ai.overlap_chars');
        foreach ($units as $unit) {
            if (!($unit['indexable'] ?? true)) continue;
            $blocks = $this->blocks(trim(str_replace("\0", '', $unit['index_text'] ?? $unit['text'])));
            $buffer = ''; $section = $unit['section'];
            $emit = function () use (&$out, &$buffer, $unit, &$section) {
                if (trim($buffer) !== '') $out[] = ['content' => trim($buffer), 'page' => $unit['page'], 'section' => $section, 'format' => 'markdown'];
                $buffer = '';
                if (count($out) > config('ai.max_chunks')) throw new RuntimeException('Tài liệu có quá nhiều đoạn.');
            };
            foreach ($blocks as $block) {
                if (preg_match('/^#{1,6}\s+(.+)$/u', $block, $match)) {
                    $emit(); $section = mb_substr($match[1], 0, 200);
                }
                // Keep normal tables/lists/code intact. Long blocks get bounded pieces.
                $pieces = mb_strlen($block) <= $size ? [$block] : mb_str_split($block, $size);
                $tableRows = explode("\n", $block);
                if (count($tableRows) > 2 && str_starts_with($tableRows[0], '|') &&
                    preg_match('/^\|[\s:|\-]+\|$/', trim($tableRows[1])) && mb_strlen($block) > $size) {
                    $header = $tableRows[0]."\n".$tableRows[1]; $tableBuffer = $header; $pieces = [];
                    foreach (array_slice($tableRows, 2) as $row) {
                        if ($tableBuffer !== $header && mb_strlen($tableBuffer."\n".$row) > $size) {
                            $pieces[] = $tableBuffer; $tableBuffer = $header;
                        }
                        $tableBuffer .= "\n".$row;
                    }
                    if ($tableBuffer !== $header) $pieces[] = $tableBuffer;
                }
                $isCode = preg_match('/^(?:\x60{3,}|~{3,})/', $block);
                if ($isCode && count($pieces) > 1) {
                    $fence = str_repeat(chr(96), 3);
                    $body = preg_replace('/^(?:\x60{3,}|~{3,})[^\n]*\n|\n(?:\x60{3,}|~{3,})\s*$/u', '', $block);
                    $pieces = array_map(fn($p) => $fence."\n".$p."\n".$fence, mb_str_split($body, max(100, $size-10)));
                }
                foreach ($pieces as $piece) {
                    if ($buffer !== '' && mb_strlen($buffer."\n\n".$piece) > $size) {
                        $previous = $buffer; $emit();
                        $last = array_slice($this->blocks($previous), -1)[0] ?? '';
                        if (mb_strlen($last) <= $overlap && mb_strlen($last."\n\n".$piece) <= $size) $buffer = $last;
                    }
                    $buffer .= ($buffer === '' ? '' : "\n\n").$piece;
                }
            }
            $emit();
        }
        return $out;
    }
    public function blocks(string $text): array
    {
        $blocks = []; $buffer = ''; $fence = null;
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^\s*(\x60{3,}|~{3,})/', $line, $m)) {
                $marker = $m[1][0];
                $fence = $fence === null ? $marker : ($fence === $marker ? null : $fence);
            }
            if ($fence === null && trim($line) === '') {
                if (trim($buffer) !== '') $blocks[] = trim($buffer);
                $buffer = '';
            } else $buffer .= ($buffer === '' ? '' : "\n").$line;
        }
        if (trim($buffer) !== '') $blocks[] = trim($buffer);
        return $blocks;
    }
}
