<?php
namespace Modules\AI\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Models\User;
class KnowledgeCollection extends Model
{
    protected $table = 'ai_collections';
    protected $guarded = ['id'];
    public function members() { return $this->belongsToMany(User::class, 'ai_collection_users', 'collection_id', 'user_id'); }
    public function documents() { return $this->hasMany(Document::class, 'collection_id'); }
    public function scopeReadable(Builder $query, User $user): Builder
    {
        if ($user->is_super_admin) return $query;
        return $query->where(fn ($q) => $q->where('owner_id', $user->id)
            ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)));
    }
    public function authorizeRead(User $user): void
    {
        abort_unless(static::readable($user)->whereKey($this->id)->exists(), 403);
    }
    public function authorizeManage(User $user): void
    {
        abort_unless($user->is_super_admin || $this->owner_id === $user->id, 403);
    }
}
