<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
class Chunk extends Model
{
    protected $table = 'ai_chunks';
    protected $guarded = ['id'];
    public function version() { return $this->belongsTo(DocumentVersion::class, 'version_id'); }
}
