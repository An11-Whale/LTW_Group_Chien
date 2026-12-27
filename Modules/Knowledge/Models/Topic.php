<?php

namespace Modules\Knowledge\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Topic extends Model
{
    protected $table = 'knowledge_topics';

    protected $hidden = ['scope_key', 'created_by', 'idempotency_key', 'creation_hash'];

    protected function casts(): array
    {
        return ['parent_id' => 'integer', 'created_by' => 'integer'];
    }

    public static function normalizeName(string $name): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $name));
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
