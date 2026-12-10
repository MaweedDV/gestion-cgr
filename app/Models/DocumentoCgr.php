<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DocumentoCgr extends Model {
 protected $table='documentos_cgr';
 protected $fillable=['requerimiento_id','subido_por','nombre_original','ruta_privada','mime','tamano','respuesta_derivacion_id'];
 public function respuestaDerivacion(){return $this->belongsTo(RespuestaDerivacion::class,'respuesta_derivacion_id');}
 public function requerimiento(){return $this->belongsTo(Requerimiento::class);}
}
