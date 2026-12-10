<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AvisoCgr extends Model {
 protected $table='avisos_cgr';
 protected $fillable=['usuario_id','requerimiento_id','tipo','titulo','mensaje','clave_unica','leido_el','derivacion_id','correo_estado','correo_intentos','correo_proximo_el','correo_enviado_el'];
 protected $casts=['leido_el'=>'datetime','correo_proximo_el'=>'datetime','correo_enviado_el'=>'datetime'];
 public function requerimiento(){return $this->belongsTo(Requerimiento::class);}
}
