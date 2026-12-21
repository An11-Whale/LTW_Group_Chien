<?php
namespace Modules\AI\Services;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class MarkdownView
{
    public function render(string $markdown, array $citations = [], int $messageId = 0): string
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 30,
        ]);
        $html = (string) $converter->convert($markdown);
        $doc = new \DOMDocument('1.0', 'UTF-8');
        @$doc->loadHTML('<?xml encoding="UTF-8"><div id="markdown-root">'.$html.'</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xpath = new \DOMXPath($doc);
        foreach (iterator_to_array($doc->getElementsByTagName('img')) as $image) {
            $image->parentNode->replaceChild($doc->createTextNode('[Hình ảnh: '.$image->getAttribute('alt').']'), $image);
        }
        $numbers = array_column($citations, 'number');
        foreach (iterator_to_array($xpath->query('//*[@id="markdown-root"]//text()[not(ancestor::a) and not(ancestor::code) and not(ancestor::pre)]')) as $text) {
            $parts = preg_split('/(\[\d+\])/', $text->nodeValue, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (count($parts) < 2) continue;
            $fragment = $doc->createDocumentFragment();
            foreach ($parts as $part) {
                if (preg_match('/^\[(\d+)\]$/', $part, $m) && in_array((int)$m[1], $numbers, true)) {
                    $a = $doc->createElement('a'); $a->appendChild($doc->createTextNode($part));
                    $a->setAttribute('class', 'ai-inline-citation');
                    $a->setAttribute('href', '#citation-'.$messageId.'-'.(int)$m[1]); $fragment->appendChild($a);
                } else $fragment->appendChild($doc->createTextNode($part));
            }
            $text->parentNode->replaceChild($fragment, $text);
        }
        $root = $doc->getElementById('markdown-root'); $out = '';
        if ($root) foreach ($root->childNodes as $node) $out .= $doc->saveHTML($node);
        return $out;
    }
    public function plain(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\0", "\u{00A0}"], ["\n", "\n", '', ' '], $text);
        return preg_replace('/([\\\\\x60*_\[\]<>])/u', '\\\\$1', $text);
    }
}
