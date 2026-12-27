<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\{Image, Link};
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Policies\ArticlePolicy;

final class DraftContent
{
    public function __construct(private AttachmentService $sources, private ArticlePolicy $policy, private SourceSpans $spans) {}

    public function normalize(array $input): array
    {
        $ids = array_map('intval', $input['files'] ?? []);
        sort($ids);
        $urls = preg_split('/\R/u', $input['references'] ?? '');
        $urls = array_values(array_unique(array_filter(array_map('trim', $urls), 'strlen')));

        return [
            'content'=>str_replace(["\r\n", "\r"], "\n", $input['content']),
            'title'=>trim($input['title']), 'topic_id'=>(int) $input['topic_id'],
            'parent_id'=>empty($input['parent_id']) ? null : (int) $input['parent_id'],
            'files'=>$ids, 'references'=>$urls,
        ];
    }

    private function link(string $url): array
    {
        $origin = request()->getSchemeAndHttpHost();
        if (str_starts_with($url, $origin.'/modules/')) {
            $url = substr($url, strlen($origin));
        }
        if (preg_match('~^/modules/knowledge/articles/([1-9]\d{0,17})$~D', $url, $m)) {
            return ['article', (int) $m[1]];
        }
        if (preg_match('~^/modules/knowledge/attachments/versions/([1-9]\d{0,17})$~D', $url, $m)) {
            return ['file', (int) $m[1]];
        }
        if (strlen($url) <= 2048 && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            && !preg_match('/[\x00-\x20\\\\]|%(?![0-9a-f]{2})/i', $url)
            && parse_url($url, PHP_URL_USER) === null
            && !preg_match('~/modules/~i', rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''))
            && !in_array(strtolower(parse_url($url, PHP_URL_HOST)), ['localhost','127.0.0.1','[::1]',strtolower(request()->getHost())], true)) {
            return ['external', null];
        }
        return ['invalid', null];
    }

    public function inspect(User $user, array $data, bool $strict, bool $lock = false): array
    {
        $environment = new Environment([
            'html_input'=>'escape', 'allow_unsafe_links'=>false, 'max_nesting_level'=>24,
            'max_delimiters_per_line'=>500, 'table'=>['max_autocompleted_cells'=>1000],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $tree = (new MarkdownParser($environment))->parse($data['content']);

        $links = array_fill_keys($data['references'], []);
        $invalid = false;
        foreach (iterator_to_array($tree->iterator(), false) as $node) {
            if ($node instanceof Image) {
                $invalid = true;
                $node->replaceWith(new Text('[Ảnh bị chặn]'));
            } elseif ($node instanceof Link) {
                $links[$node->getUrl()][] = $node;
            }
        }
        if ($strict && count($links) > 60) {
            throw ValidationException::withMessages(['references'=>'Giới hạn 60 đường dẫn khác nhau mỗi bài.']);
        }

        $ids = $data['files'];
        $articleIds = [];
        foreach (array_keys($links) as $url) {
            [$type, $id] = $types[$url] = $this->link($url);
            if ($type === 'file') {
                $ids[] = $id;
            } elseif ($type === 'article') {
                $articleIds[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        $problem = $ids ? $this->sources->problem($user) : null;
        $files = $ids && !$problem ? $this->sources->available($user, $ids, $lock) : [];
        $permitted = $articleIds ? $this->policy->visibleDrafts($user, Article::query())
            ->whereIntegerInRaw('id', $articleIds)->with('currentVersion')->get()
            ->filter(fn ($a) => $a->currentVersion && $this->spans->readable($user, $a->currentVersion->context ?? []))
            ->pluck('id')->all() : [];
        $unavailable = count($files) !== count($ids);
        $checked = [];
        foreach ($links as $url => $nodes) {
            [$type, $id] = $types[$url];
            $ok = match ($type) {
                'file' => isset($files[$id]),
                'article' => in_array($id, $permitted),
                'external' => true,
                default => false,
            };
            if (!$ok) {
                $invalid = true;
            }
            foreach ($nodes as $node) {
                if ($ok) {
                    $node->data->set('attributes/rel', 'noreferrer noopener nofollow');
                    $node->data->set('attributes/target', '_blank');
                } else {
                    $node->replaceWith(new Text('[Liên kết không khả dụng]'));
                }
            }
            $checked[] = ['url'=>$ok ? $url : null, 'external'=>$type === 'external'];
        }

        if ($strict && ($invalid || $unavailable)) {
            throw ValidationException::withMessages(['references'=>$problem ?? ($unavailable
                ? 'Tệp đã thu hồi hoặc ngoài quyền. Hãy bỏ nguồn không còn truy cập được và chọn lại.'
                : 'Có liên kết sai hoặc ngoài quyền. Dùng URL HTTP(S), đường dẫn bài hay phiên bản tệp nội bộ được phép. Hãy tải ảnh lên thay vì nhúng.')]);
        }
        $required = $data['required'] ?? config('knowledge.drafts.require_sources');
        $hasSource = $files || array_filter(array_column($checked, 'url'));
        $missing = ($required && !$hasSource) || $unavailable || $invalid;

        return [
            'html'=>(string) (new HtmlRenderer($environment))->renderDocument($tree),
            'checked'=>$checked, 'attachments'=>$files, 'missing'=>$missing,
            'unavailable'=>$unavailable || $invalid, 'problem'=>$problem,
            'snapshot'=>[
                'files'=>$data['files'], 'references'=>$data['references'], 'parent_id'=>$data['parent_id'],
                'sources'=>array_map(fn ($v) => ['attachment_id'=>(int) $v->attachment_id,
                    'revision'=>(int) $v->revision, 'version_id'=>(int) $v->id], array_values($files)),
                'required'=>$required, 'missing'=>$missing,
            ],
        ];
    }
}
