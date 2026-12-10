<?php
namespace App\Console\Commands;
use App\Models\{AvisoCgr,Derivacion,User};
use App\Http\Controllers\RespuestaDerivacionController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Cache,Mail};
class EnviarCorreosCgr extends Command {
 protected $signature='cgr:enviar-correos {--limite=50}';
 protected $description='Procesa la bandeja persistente de correos CGR';
 public function handle(): int {
  $lock=Cache::lock('cgr:correo:procesador',3600);
  if(!$lock->get()){ $this->info('Ya existe un procesamiento activo.'); return self::SUCCESS; }
  try {
   $items=AvisoCgr::where('correo_estado','pendiente')->where(fn($q)=>$q->whereNull('correo_proximo_el')->orWhere('correo_proximo_el','<=',now()))->orderBy('id')->limit(max(1,min(100,(int)$this->option('limite'))))->get();
   foreach($items as $a){
    $u=User::find($a->usuario_id);$d=$a->derivacion_id?Derivacion::find($a->derivacion_id):null;
    if(!$u || !$u->activo || !filter_var($u->email,FILTER_VALIDATE_EMAIL) || ($a->derivacion_id && (!$d || !RespuestaDerivacionController::puedeVer($d,$u)))){
     $a->update(['correo_estado'=>'omitido']);continue;
    }
    if($d && in_array($a->tipo,['plazo_derivacion','recordatorio_derivacion'],true) && (!$d->pendienteUnidad() || $d->requerimiento->estado==='finalizado' || $d->requerimiento->etapa_flujo==='cerrado')){ $a->update(['correo_estado'=>'omitido']);continue; }
    try {
     $url=$d?route('derivaciones.show',$d):route('avisos.index');
     // No enviar asunto del expediente, antecedentes ni documentos por correo.
     $texto="Tiene una nueva notificación en el sistema municipal Gestión-CGR.\n";
     if($d && in_array($a->tipo,['derivacion','plazo_derivacion','recordatorio_derivacion'],true)) $texto.='Fecha límite de respuesta: '.$d->fecha_limite->format('d/m/Y').'. Días corridos restantes: '.$d->diasRestantes().".\n";
     $texto.="Ingrese con su cuenta institucional para consultar el aviso:\n".$url."\nMensaje automático; no responda a este correo.";
     Mail::raw($texto,fn($m)=>$m->to($u->email)->subject('Gestión-CGR | '.$a->titulo));
     $a->update(['correo_estado'=>in_array(config('mail.default'),['log','array'],true)?'simulado':'enviado','correo_intentos'=>$a->correo_intentos+1,'correo_enviado_el'=>now(),'correo_proximo_el'=>null]);
    } catch(\Throwable $e){
     $intentos=$a->correo_intentos+1;
     $a->update(['correo_intentos'=>$intentos,'correo_estado'=>$intentos>=5?'fallido':'pendiente','correo_proximo_el'=>$intentos>=5?null:now()->addMinutes(15*$intentos)]);
     // No registrar credenciales ni contenido de correo.
     $this->warn('Fallo de correo para aviso #'.$a->id.'; intento '.$intentos.'.');
     if (app()->environment('local')) {
            $this->error(get_class($e));
            $this->error($e->getMessage());
        }
    }
   }
   $this->info('Avisos procesados: '.$items->count());
   return self::SUCCESS;
  } finally {$lock->release();}
 }
}
