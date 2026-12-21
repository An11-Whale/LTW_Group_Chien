<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SystemModule extends Model { protected $fillable=['code','label','icon','color','enabled','sort_order']; protected function casts():array{return ['enabled'=>'boolean','sort_order'=>'integer'];} }
