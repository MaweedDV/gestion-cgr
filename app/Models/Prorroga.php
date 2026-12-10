<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prorroga extends Model {
 protected $fillable=['requerimiento_id','derivacion_id','solicitado_por','nueva_fecha_solicitada','nueva_fecha_aprobada','estado','motivo','fecha_anterior','resuelto_por','resuelto_el','observaciones_resolucion','referencia_oficial','ruta_respaldo','nombre_respaldo','ruta_resolucion','nombre_resolucion'];
 protected $casts=['nueva_fecha_solicitada'=>'date','nueva_fecha_aprobada'=>'date','fecha_anterior'=>'date','resuelto_el'=>'datetime'];
 public function derivacion(){return $this->belongsTo(Derivacion::class);}
 public function requerimiento(){return $this->belongsTo(Requerimiento::class);}
 public function solicitante(){return $this->belongsTo(User::class,'solicitado_por');}
 public function resolutor(){return $this->belongsTo(User::class,'resuelto_por');}
}
