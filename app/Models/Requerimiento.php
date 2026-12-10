<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Requerimiento extends Model
{
    use SoftDeletes;
    protected $fillable = ['folio','numero_oficio','area','tipo','asunto','descripcion','fecha_recepcion','fecha_limite','fecha_limite_interna','fecha_respuesta','estado','prioridad','creado_por','responsable_id','unidad_responsable','etapa_flujo','referencia_envio_externo','enviado_externamente_el'];
    protected $casts = ['fecha_recepcion'=>'date','fecha_limite'=>'date','fecha_limite_interna'=>'date','fecha_respuesta'=>'date','enviado_externamente_el'=>'datetime'];
    public function derivaciones() { return $this->hasMany(Derivacion::class); }
    public function movimientosFlujo() { return $this->hasMany(MovimientoFlujo::class)->latest(); }
    public function actuaciones() { return $this->hasMany(Actuacion::class)->latest(); }
    public function documentos() { return $this->hasMany(DocumentoCgr::class)->latest(); }
    public function prorrogas() { return $this->hasMany(Prorroga::class)->latest(); }
    public function responsable() { return $this->belongsTo(User::class,'responsable_id'); }
    public function creador() { return $this->belongsTo(User::class,'creado_por'); }
}
