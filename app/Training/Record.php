<?php

namespace App\Training;

use Illuminate\Database\Eloquent\Model;

class Record extends Model
{
    protected $table = 'training_records';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['payload' => 'array', 'revision' => 'integer', 'owner_id' => 'integer'];
    }
    public function runs() { return $this->hasMany(Run::class, 'record_id'); }
    public function audits() { return $this->hasMany(Audit::class, 'record_id'); }
    public function revisions() { return $this->hasMany(Revision::class, 'record_id'); }
}
