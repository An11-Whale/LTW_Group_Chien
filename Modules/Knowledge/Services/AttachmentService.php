<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Knowledge\Policies\AttachmentPolicy;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

final class AttachmentService
{
    private Filesystem $disk;

    public function __construct(
        private KnowledgeScope $scope,
        private AttachmentPolicy $policy,
        private AttachmentFile $files,
        private AuditWriter $audit,
    ) {
        $this->disk = Storage::build([
            'driver'=>'local',
            'root'=>storage_path('app/private/knowledge/attachments'),
            'visibility'=>'private', 'directory_visibility'=>'private', 'throw'=>true,
        ]);
    }

    public function problem(User $user): ?string
    {
        if ($problem = $this->policy->problem($user)) {
            return $problem;
        }

        return Schema::hasTable('knowledge_attachments') && Schema::hasTable('knowledge_attachment_versions')
            ? null : 'Kho tệp chưa sẵn sàng. Hãy kiểm tra migration của Kiến thức.';
    }

    private function owned(User $user): Builder
    {
        return $this->policy->owned($user, DB::table('knowledge_attachments'));
    }

    private function versions(User $user): Builder
    {
        return $this->owned($user)->whereNull('revoked_at')
            ->join('knowledge_attachment_versions as v', 'knowledge_attachments.id', '=', 'v.attachment_id');
    }

    // Chỉ trả về dữ liệu mô tả. Không phát URL công khai hoặc khóa lưu trữ.
    public function available(User $user, ?array $ids = null, bool $lock = false): array
    {
        $query = $this->versions($user)->select('v.id', 'v.attachment_id', 'v.revision', 'latest',
            'filename', 'bytes', 'mime', 'storage_key', 'checksum');
        if ($ids !== null) {
            $query->whereIntegerInRaw('v.id', $ids);
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        $result = [];
        foreach ($query->orderByDesc('v.id')->get() as $row) {
            $key = strtolower($row->storage_key);
            if (!$this->disk->exists($key)) {
                continue;
            }
            // Kiểm tra lại nội dung trước khi lưu tham chiếu vào phiên bản bài.
            if ($lock && !hash_equals($row->checksum, hash('sha256', $this->disk->get($key)))) {
                continue;
            }
            unset($row->storage_key);
            $result[$row->id] = $row;
        }

        return $result;
    }

    public function read(User $user, int $id): object
    {
        $version = $this->versions($user)->where('v.id', $id)->first(['v.*', 'latest']);
        abort_unless($version, 404);
        $key = strtolower($version->storage_key);
        abort_unless($this->disk->exists($key), 404);
        $version->payload = $this->disk->get($key);
        abort_unless(is_string($version->payload) && hash_equals($version->checksum, hash('sha256', $version->payload)),
            409, 'Tệp không khớp phiên bản đã lưu. Hãy báo quản trị viên.');
        unset($version->storage_key);

        return $version;
    }

    public function upload(User $user, UploadedFile $file, string $key, ?int $attachment, ?int $base): object
    {
        abort_if($this->problem($user) !== null, 403);
        [$name, $mime, $bytes] = $this->files->inspect($file);
        $checksum = hash('sha256', $bytes);
        $fingerprint = hash('sha256', json_encode([$name, $checksum, $attachment, $base], JSON_THROW_ON_ERROR));
        $request = ['actor_id'=>$user->id, 'request_key'=>strtolower($key)];
        $storageKey = (string) Str::uuid();

        $save = function () use ($user, $attachment, $base, $fingerprint, $request, $name, $mime, $bytes, $checksum, $storageKey) {
            $owned = $this->owned($user)->whereNull('revoked_at')->lockForUpdate();
            if ($attachment !== null) {
                $current = (clone $owned)->find($attachment);
                abort_unless($current, 404);
            }
            $versions = DB::table('knowledge_attachment_versions');
            if ($found = (clone $versions)->where($request)->first(['id','attachment_id','fingerprint'])) {
                abort_unless($owned->find($found->attachment_id), 404);
                abort_unless(hash_equals($found->fingerprint, $fingerprint), 409);
                return $found->id;
            }

            $scope = $this->scope->key($user);
            if ($attachment !== null) {
                if ((int) $current->latest !== $base) {
                    throw new ConflictHttpException('Tệp đã thay đổi. Hãy kiểm tra phiên bản mới nhất.');
                }
                $revision = $base + 1;
                DB::table('knowledge_attachments')->where('id', $attachment)->update(['latest'=>$revision]);
                $event = 'attachment.revised';
            } else {
                $revision = 1;
                $attachment = DB::table('knowledge_attachments')->insertGetId([
                    'scope_key'=>$scope, 'owner_id'=>$user->id, 'latest'=>1,
                ]);
                $event = 'attachment.uploaded';
            }
            $id = $versions->insertGetId($request + [
                'attachment_id'=>$attachment, 'revision'=>$revision, 'fingerprint'=>$fingerprint,
                'created_at'=>now('UTC'), 'filename'=>$name, 'mime'=>$mime, 'bytes'=>strlen($bytes),
                'checksum'=>$checksum, 'storage_key'=>$storageKey,
            ]);
            $this->disk->put($storageKey, $bytes, 'private');
            $this->audit->record($user, $scope, $event, $attachment, $request['request_key'], "Tải tệp riêng v$revision");

            return $id;
        };

        try {
            try {
                $id = DB::transaction($save);
            } catch (UniqueConstraintViolationException $collision) {
                // Hai yêu cầu cùng khóa có thể đồng thời tạo hai tệp mới.
                if (!DB::table('knowledge_attachment_versions')->where($request)->exists()) {
                    throw $collision;
                }
                $id = DB::transaction($save);
            }
        } catch (Throwable $e) {
            // Khóa UUID chỉ thuộc lần gửi này. Dọn tệp nếu ghi metadata hoặc audit thất bại.
            $this->disk->delete($storageKey);
            throw $e;
        }

        return $this->available($user, [$id])[$id] ?? abort(404);
    }

    public function revoke(User $user, int $id, string $reason, string $key): void
    {
        DB::transaction(function () use ($user, $id, $reason, $key) {
            $attachment = $this->owned($user)->lockForUpdate()->find($id);
            abort_unless($attachment, 404);
            if ($attachment->revoked_at) {
                abort_unless(strtolower($attachment->revoke_key) === $key && $attachment->reason === $reason, 409);
                return;
            }
            DB::table('knowledge_attachments')->where('id', $id)->update([
                'revoked_at'=>now('UTC'), 'reason'=>$reason, 'revoke_key'=>$key,
            ]);
            $this->audit->record($user, $this->scope->key($user), 'attachment.revoked', $id, $key, $reason);
        }, 3);
    }
}
