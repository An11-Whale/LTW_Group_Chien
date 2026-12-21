<?php

namespace App\Training;

use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    protected $table = 'training_audits';
    protected $guarded = ['id'];
    protected function casts(): array { return ['revision' => 'integer']; }
}
