<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
class Message extends Model
{
    protected $table = 'ai_messages';
    protected $guarded = ['id'];
    protected function casts(): array { return ['citations' => 'array']; }
}
