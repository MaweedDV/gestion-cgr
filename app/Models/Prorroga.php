<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prorroga extends Model {
 protected $fillable=['requerimiento_id','solicitado_por','nueva_fecha_solicitada','nueva_fecha_aprobada','estado','motivo'];
 protected $casts=['nueva_fecha_solicitada'=>'date','nueva_fecha_aprobada'=>'date'];
}
