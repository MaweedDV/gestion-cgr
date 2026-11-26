<?php
namespace App\Services;
use App\Models\{AvisoCgr,Requerimiento};
use Illuminate\Support\Facades\DB;
class AvisosCgr {
 public static function crear(int $usuarioId, ?Requerimiento $requerimiento, string $tipo, string $titulo, string $mensaje, string $clave): void {
  AvisoCgr::firstOrCreate(['clave_unica'=>$clave], [
   'usuario_id'=>$usuarioId,'requerimiento_id'=>$requerimiento?->id,
   'tipo'=>$tipo,'titulo'=>$titulo,'mensaje'=>$mensaje
  ]);
 }
 public static function asignacion(Requerimiento $r, int $usuarioId): void {
  // El identificador incluye la versión de asignación para permitir avisos posteriores.
  self::crear($usuarioId,$r,'asignacion','Nuevo requerimiento asignado',
    'Se le asignó el expediente '.$r->folio.': '.$r->asunto,
    'asignacion-'.$r->id.'-'.$usuarioId.'-'.(string) str_replace('.','',microtime(true)));
 }
}
