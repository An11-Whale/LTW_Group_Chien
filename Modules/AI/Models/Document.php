<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
class Document extends Model
{
    protected $table = 'ai_documents';
    protected $guarded = ['id'];
    public function collection() { return $this->belongsTo(KnowledgeCollection::class, 'collection_id'); }
    public function versions() { return $this->hasMany(DocumentVersion::class, 'document_id'); }
    public function currentVersion() { return $this->belongsTo(DocumentVersion::class, 'current_version_id'); }
}
