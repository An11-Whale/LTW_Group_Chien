<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Models\Topic;
use Modules\Knowledge\Policies\TopicPolicy;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class TopicService
{
    public function __construct(
        private readonly KnowledgeScope $scope,
        private readonly TopicPolicy $policy,
        private readonly AuditWriter $audit,
    ) {}

    public function parents(User $user): array
    {
        return $this->options($user, 'parent');
    }

    public function writable(User $user): array
    {
        return $this->options($user, 'write');
    }

    private function scopeKey(User $user): string
    {
        abort_unless($user->can('access Knowledge'), 403);
        $scope = $this->scope->key($user);
        abort_if(blank($scope) || mb_strlen($scope) > 64, 403);

        return $scope;
    }

    private function allowed(User $user, string $scope, string $purpose): Builder
    {
        $query = Topic::query()->where('scope_key', $scope)->where('status', 'active');

        return $this->policy->allowed($user, $query, $purpose);
    }

    /** @return list<array{id: int, name: string, parent_id: ?int}> */
    private function options(User $user, string $purpose): array
    {
        $scope = $this->scopeKey($user);
        $topics = $this->allowed($user, $scope, $purpose)
            ->orderBy('id')->get(['id', 'name', 'parent_id', 'scope_key', 'status']);

        // Chỉ duyệt từ gốc có quyền. Nhánh mất cha, cha bị ẩn và chu trình đều bị loại.
        $children = [];
        foreach ($topics as $topic) {
            if ($topic->scope_key === $scope && $topic->status === 'active') {
                $children[$topic->parent_id ?? 0][$topic->id] = [
                    'id' => $topic->id, 'name' => $topic->name, 'parent_id' => $topic->parent_id,
                ];
            }
        }

        $rows = array_values($children[0] ?? []);
        for ($i = 0; $i < count($rows); $i++) {
            foreach ($children[$rows[$i]['id']] ?? [] as $child) {
                $rows[] = $child;
            }
        }

        return $rows;
    }

    /** Đọc lại toàn bộ chuỗi cha trong giao dịch, kể cả khi gửi lặp. */
    private function lockBranch(User $user, string $scope, ?int $id, string $purpose): ?Topic
    {
        $parent = null;
        $seen = [];
        while ($id !== null) {
            abort_if(isset($seen[$id]), 404);
            $seen[$id] = true;
            $node = $this->allowed($user, $scope, $purpose)->lockForUpdate()->find($id);
            abort_unless($node && $node->scope_key === $scope && $node->status === 'active', 404);
            $parent ??= $node;
            $id = $node->parent_id;
        }

        return $parent;
    }

    /** Gọi trong giao dịch tạo nháp, dùng đúng tập quyền như writable(). */
    public function lockWritable(User $user, int $topicId): Topic
    {
        return $this->lockBranch($user, $this->scopeKey($user), $topicId, 'write');
    }

    /** @param array{name: string, parent_id?: int|null, idempotency_key: string} $data */
    public function create(User $user, array $data): Topic
    {
        $name = Topic::normalizeName($data['name']);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $key = strtolower($data['idempotency_key']);
        $hash = hash('sha256', json_encode(['name' => $name, 'parent_id' => $parentId], JSON_THROW_ON_ERROR));

        $attempt = function (?UniqueConstraintViolationException $collision) use ($user, $name, $parentId, $key, $hash): Topic {
            $scope = $this->scopeKey($user);
            abort_unless($this->policy->canCreateTopics($user), 403);
            $parent = $this->lockBranch($user, $scope, $parentId, 'parent');
            abort_unless($this->policy->create($user, $parent), 403);

            $existing = Topic::query()->where('scope_key', $scope)
                ->where('created_by', $user->id)->where('idempotency_key', $key)->first();
            if ($existing) {
                abort_unless($existing->scope_key === $scope && $existing->status === 'active', 404);
                // Quyền tạo ở cha có thể còn dù quyền trên chính kết quả đã bị thu hồi.
                abort_unless(
                    $this->allowed($user, $scope, 'parent')->whereKey($existing->id)->exists()
                    || $this->allowed($user, $scope, 'write')->whereKey($existing->id)->exists(),
                    404
                );
                if (!hash_equals($existing->creation_hash, $hash)) {
                    throw new ConflictHttpException(
                        'Yêu cầu này đã được dùng với dữ liệu khác. Hãy quay lại danh sách và tải lại trang để tạo chủ đề mới.'
                    );
                }

                return $existing;
            }
            if ($collision) {
                throw $collision;
            }

            $topic = new Topic();
            $topic->scope_key = $scope;
            $topic->created_by = $user->id;
            $topic->parent_id = $parentId;
            $topic->name = $name;
            $topic->status = 'active';
            $topic->idempotency_key = $key;
            $topic->creation_hash = $hash;
            $topic->save();
            $this->audit->record($user, $scope, 'topic.created', $topic->id, $key);

            return $topic;
        };

        try {
            return DB::transaction(fn () => $attempt(null));
        } catch (UniqueConstraintViolationException $e) {
            // Sau rollback, chỉ trả bản thắng nếu đúng người, phạm vi, khóa và nội dung.
            return DB::transaction(fn () => $attempt($e));
        }
    }
}
