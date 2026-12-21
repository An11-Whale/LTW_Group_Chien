<?php

namespace App\Training;

use Illuminate\Database\Eloquent\Model;

class Run extends Model
{
    protected $table = 'training_runs';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['result' => 'array', 'revision' => 'integer', 'requested_by' => 'integer'];
    }
    public function record() { return $this->belongsTo(Record::class, 'record_id'); }
}
