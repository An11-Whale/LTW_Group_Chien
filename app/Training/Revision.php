<?php

namespace App\Training;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Snapshot có ACL thông qua parent Record. Không có endpoint sửa/xóa riêng. */
class Revision extends Model
{
    protected $table = 'training_revisions';
    protected $guarded = ['id'];
    protected function casts(): array { return ['payload' => 'array', 'revision' => 'integer']; }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Snapshot bất biến; hãy tạo revision mới.'));
        static::deleting(fn () => throw new LogicException('Không xóa riêng lịch sử; retention thuộc parent record.'));
        // FK cascade khi xóa fixture/parent là chủ đích; không phải đường sửa revision.
        // Bulk SQL/query-builder bypasses model events: code review phải cấm đường
        // cập nhật snapshot đó; guard này không thay quyền quản trị database.
    }
}
