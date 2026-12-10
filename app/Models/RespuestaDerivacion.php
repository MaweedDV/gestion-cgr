<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RespuestaDerivacion extends Model {
 protected $table='respuestas_derivaciones';
 protected $fillable=['usuario_id','mensaje','estado','revisado_por','revisada_el','observaciones'];
 protected $casts=['revisada_el'=>'datetime'];
 public function derivacion(){return $this->belongsTo(Derivacion::class);}
 public function documentos(){return $this->hasMany(DocumentoCgr::class,'respuesta_derivacion_id');}
 public function autor(){return $this->belongsTo(User::class,'usuario_id');}
 public function revisor(){return $this->belongsTo(User::class,'revisado_por');}
}
