<?php

namespace Modules\Knowledge\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleVersion extends Model
{
    public $timestamps = false;

    protected $table = 'knowledge_article_versions';

    protected $casts = ['context' => 'array'];

    protected $fillable = [
        'article_id', 'version_number', 'editor_id',
        'title', 'content', 'change_reason', 'context', 'created_at',
    ];
}
