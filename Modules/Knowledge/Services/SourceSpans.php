<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

final class SourceSpans
{
    public function __construct(private AttachmentService $sources) {}

    // [start, end) tính theo ký tự Unicode của đúng phiên bản UTF-8.
    public function check(User $user, array $spans, array $files, bool $new): array
    {
        $result = [];
        $cache = [];
        foreach ($spans as $span) {
            $id = (int) $span['version_id'];
            $start = (int) $span['start'];
            $end = (int) $span['end'];
            if (!isset($files[$id]) || !str_starts_with($files[$id]->mime, 'text/')
                || ($new && $files[$id]->revision != $files[$id]->latest)) {
                throw ValidationException::withMessages(['files'=>'Nguồn đề nghị thiếu, đã đổi phiên bản hoặc không còn quyền.']);
            }
            $bytes = $cache[$id] ??= $this->sources->read($user, $id)->payload;
            if ($end <= $start || $start < 0 || $end > mb_strlen($bytes)
                || !hash_equals($span['sha256'], hash('sha256', mb_substr($bytes, $start, $end - $start)))) {
                throw ValidationException::withMessages(['files'=>'Vị trí trích dẫn không khớp văn bản nguồn.']);
            }
            $result[] = ['version_id'=>$id, 'start'=>$start, 'end'=>$end, 'sha256'=>$span['sha256']];
        }

        return $result;
    }

    public function readable(User $user, array $context): bool
    {
        if (empty($context['spans'])) {
            return true;
        }
        $ids = array_unique(array_column($context['spans'], 'version_id'));

        return !$this->sources->problem($user) && count($this->sources->available($user, $ids)) === count($ids);
    }
}
