<?php

namespace App\Training;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** DEMO local only. Không có route cho SV liệt kê registry hoặc đọc login_secret. */
class StudentAccount extends Model
{
    protected $table = 'training_students';
    protected $guarded = ['id'];
    protected $hidden = ['login_secret'];

    protected function casts(): array
    {
        return ['seat' => 'integer', 'user_id' => 'integer', 'role_id' => 'integer',
            'login_secret' => 'encrypted'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function role() { return $this->belongsTo(Role::class); }
}
