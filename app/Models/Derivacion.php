<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Derivacion extends Model {
 protected $table='derivaciones';
 protected $fillable=['requerimiento_id','unidad_id','enviado_por','direccion_origen','instrucciones','fecha_limite','estado','recibida_el','recibida_por','ultimo_recordatorio_el','motivo_anulacion'];
 protected $casts=['fecha_limite'=>'date','recibida_el'=>'datetime','ultimo_recordatorio_el'=>'datetime'];
 public function requerimiento(){return $this->belongsTo(Requerimiento::class);}
 public function unidad(){return $this->belongsTo(Unidad::class);}
 public function emisor(){return $this->belongsTo(User::class,'enviado_por');}
 public function receptor(){return $this->belongsTo(User::class,'recibida_por');}
 public function respuestas(){return $this->hasMany(RespuestaDerivacion::class)->orderByDesc('id');}
 public function pendienteUnidad(): bool {return in_array($this->estado,['enviada','recibida','observada'],true);}
 public function diasRestantes(): int {return (int) now('America/Santiago')->startOfDay()->diffInDays(\Carbon\Carbon::parse($this->fecha_limite->toDateString(),'America/Santiago'),false);}
}
