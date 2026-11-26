<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MovimientoFlujo extends Model {
    protected $table='movimientos_flujo';
    protected $fillable=['usuario_id','accion','etapa_origen','etapa_destino','observacion','referencia_externa','fecha_actuacion','documento_cgr_id'];
    protected $casts=['fecha_actuacion'=>'date'];
    public function usuario(){return $this->belongsTo(User::class,'usuario_id');}
    public function documento(){return $this->belongsTo(DocumentoCgr::class,'documento_cgr_id');}
}
