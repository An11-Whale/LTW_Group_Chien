<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
class Conversation extends Model
{
    protected $table = 'ai_conversations';
    protected $guarded = ['id'];
    public function messages() { return $this->hasMany(Message::class, 'conversation_id'); }
    public function collection() { return $this->belongsTo(KnowledgeCollection::class, 'collection_id'); }
}
