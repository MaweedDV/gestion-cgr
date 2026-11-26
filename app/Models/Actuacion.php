<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Actuacion extends Model {
 protected $fillable=['requerimiento_id','usuario_id','accion','estado_anterior','estado_nuevo','observaciones'];
 public function usuario(){return $this->belongsTo(User::class,'usuario_id');}
}
