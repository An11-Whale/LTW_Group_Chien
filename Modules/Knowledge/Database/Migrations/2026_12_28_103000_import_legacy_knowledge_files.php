<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Chỉ áp dụng cho kho tệp riêng đã phát hành cùng PR #2 của nhóm.
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (!DB::table('migrations')->where('migration', '2026_12_28_100000_create_private_sources')->exists()) {
            return;
        }
        if (!Schema::hasTable('doc_sources') || !Schema::hasTable('doc_source_versions')) {
            throw new RuntimeException('Thiếu bảng nguồn cũ. Hãy khôi phục bản sao lưu trước khi nâng cấp.');
        }
        if (DB::table('knowledge_attachments')->exists()) {
            throw new RuntimeException('Kho đích đã có tệp. Hãy kiểm tra dữ liệu trước khi chuyển.');
        }

        $disk = Storage::build([
            'driver'=>'local', 'root'=>storage_path('app/private/knowledge/attachments'),
            'visibility'=>'private', 'directory_visibility'=>'private', 'throw'=>true,
        ]);
        $written = [];
        try {
            DB::transaction(function () use ($disk, &$written) {
                $attachments = $versions = [];
                foreach (DB::table('doc_sources')->lazyById() as $file) {
                    $attachments[$file->id] = DB::table('knowledge_attachments')->insertGetId([
                        'scope_key'=>$file->scope_key, 'owner_id'=>$file->owner_id, 'latest'=>$file->latest,
                        'revoked_at'=>$file->revoked_at, 'reason'=>$file->reason, 'revoke_key'=>$file->revoke_key,
                    ]);
                }
                foreach (DB::table('doc_source_versions')->lazyById(5) as $v) {
                    $bytes = base64_decode($v->payload, true);
                    if ($bytes === false || strlen($bytes) != $v->bytes || !hash_equals($v->checksum, hash('sha256', $bytes))) {
                        throw new RuntimeException("Phiên bản nguồn $v->id sai checksum. Dừng chuyển dữ liệu.");
                    }
                    $key = (string) Str::uuid();
                    $written[] = $key;
                    $disk->put($key, $bytes, 'private');
                    $versions[$v->id] = DB::table('knowledge_attachment_versions')->insertGetId([
                        'attachment_id'=>$attachments[$v->document_id], 'revision'=>$v->revision,
                        'actor_id'=>$v->actor_id, 'request_key'=>$v->request_key, 'fingerprint'=>$v->fingerprint,
                        'filename'=>$v->filename, 'mime'=>$v->mime, 'bytes'=>$v->bytes,
                        'checksum'=>$v->checksum, 'storage_key'=>$key, 'created_at'=>$v->created_at,
                    ]);
                }

                $map = fn ($id) => $versions[$id] ?? throw new RuntimeException("Không tìm thấy phiên bản tệp $id.");
                $link = fn ($s) => preg_replace_callback('~/modules/documents/sources/versions/([1-9]\d*)~',
                    fn ($m) => isset($versions[$m[1]]) ? '/modules/knowledge/attachments/versions/'.$versions[$m[1]] : $m[0], $s);
                foreach (DB::table('knowledge_article_versions')->whereNotNull('context')->lazyById(50) as $v) {
                    $ctx = json_decode($v->context, true, flags: JSON_THROW_ON_ERROR);
                    if (empty($ctx['sources']) && empty($ctx['files']) && empty($ctx['spans'])) {
                        continue;
                    }
                    foreach ($ctx['sources'] ?? [] as $i=>$source) {
                        $ctx['sources'][$i] = [
                            'attachment_id'=>$attachments[$source['document_id']],
                            'version_id'=>$map($source['version_id']), 'revision'=>$source['revision'],
                        ];
                    }
                    foreach ($ctx['spans'] ?? [] as $i=>$span) {
                        $ctx['spans'][$i]['version_id'] = $map($span['version_id']);
                    }
                    $ctx['files'] = array_map($map, $ctx['files'] ?? []);
                    $ctx['references'] = array_map($link, $ctx['references'] ?? []);
                    DB::table('knowledge_article_versions')->where('id',$v->id)->update([
                        'context'=>json_encode($ctx, JSON_THROW_ON_ERROR), 'content'=>$link($v->content),
                    ]);
                }
            });
        } catch (Throwable $e) {
            foreach ($written as $key) {
                $disk->delete($key);
            }
            throw $e;
        }
    }

    public function down(): void
    {
        if (DB::table('migrations')->where('migration', '2026_12_28_100000_create_private_sources')->exists()) {
            throw new RuntimeException('Phục hồi đồng thời mã nguồn, DB và tệp từ bản sao lưu trước khi chuyển kho.');
        }
    }
};
