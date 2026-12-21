<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
class DocumentVersion extends Model
{
    protected $table = 'ai_versions';
    protected $guarded = ['id'];
    protected function casts(): array { return ['parse_warnings' => 'array']; }
    public function document() { return $this->belongsTo(Document::class, 'document_id'); }
    public function chunks() { return $this->hasMany(Chunk::class, 'version_id'); }
}
