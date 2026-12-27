<?php

namespace Modules\Knowledge\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $table = 'knowledge_articles';

    protected $fillable = [
        'parent_id', 'scope_key', 'topic_id', 'author_id',
        'status', 'idempotency_key', 'creation_hash',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function currentVersion(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ArticleVersion::class)->ofMany('version_number', 'max');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class);
    }
}
