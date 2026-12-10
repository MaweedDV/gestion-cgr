<?php
namespace App\Services;
use App\Models\{AvisoCgr,Requerimiento};
use Illuminate\Support\Facades\DB;
class AvisosCgr {
 public static function crear(int $usuarioId, ?Requerimiento $requerimiento, string $tipo, string $titulo, string $mensaje, string $clave, ?int $derivacionId=null): void {
  AvisoCgr::firstOrCreate(['clave_unica'=>$clave], [
   'usuario_id'=>$usuarioId,'requerimiento_id'=>$requerimiento?->id,
   'tipo'=>$tipo,'titulo'=>$titulo,'mensaje'=>$mensaje,'derivacion_id'=>$derivacionId,
   'correo_estado'=>in_array($tipo,['despacho_solicitado','despacho_finalizado','prorroga_solicitud','prorroga_resolucion','asignacion','derivacion','respuesta_derivacion','revision_derivacion','anulacion_derivacion','recordatorio_derivacion','plazo_derivacion','plazo_interno','vencido','vence_hoy','proximo_vencimiento'],true)?'pendiente':'no_aplica'
  ]);
 }
 public static function asignacion(Requerimiento $r, int $usuarioId): void {
  // El identificador incluye la versión de asignación para permitir avisos posteriores.
  self::crear($usuarioId,$r,'asignacion','Nuevo requerimiento asignado',
    'Se le asignó el expediente '.$r->folio.': '.$r->asunto,
    'asignacion-'.$r->id.'-'.$usuarioId.'-'.(string) str_replace('.','',microtime(true)));
 }
}
