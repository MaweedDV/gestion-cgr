<?php
namespace App\Console\Commands;
use App\Models\{Derivacion,Requerimiento,User};
use App\Services\AvisosCgr;
use Illuminate\Console\Command;
class GenerarAvisosDerivacionesCgr extends Command {
 protected $signature='cgr:avisos-derivaciones';
 protected $description='Genera avisos por vencimientos internos y de unidades';
 public function handle(): int {
  $hoy=now('America/Santiago')->startOfDay();$fecha=$hoy->toDateString();
  Derivacion::whereIn('estado',['enviada','recibida','observada'])->whereDate('fecha_limite','<=',$hoy->copy()->addDays(5)->toDateString())->whereHas('unidad',fn($q)=>$q->where('activa',true))->whereHas('requerimiento',fn($q)=>$q->whereNotIn('estado',['respondido','finalizado'])->where('etapa_flujo','!=','cerrado'))->with(['unidad','requerimiento'])->chunkById(100,function($items)use($fecha){
   foreach($items as $d){
    $dias=$d->diasRestantes();if($dias>0&&!in_array($dias,[5,3,1],true))continue;
    $titulo=$dias<0?'Derivación vencida':($dias===0?'Derivación vence hoy':'Próximo vencimiento de derivación');
    $mensaje=$d->requerimiento->folio.' · '.$d->unidad->nombre.' · Fecha límite: '.$d->fecha_limite->format('d/m/Y').' · Días corridos restantes: '.$dias;
    $usuarios=$d->unidad->funcionarios()->where('activo',true)->where('rol','unidad')->pluck('id');
    if($dias<=0)$usuarios=$usuarios->merge(User::where('activo',true)->where('rol',$d->direccion_origen)->pluck('id'))->unique();
    foreach($usuarios as $id) AvisosCgr::crear($id,null,'plazo_derivacion',$titulo,$mensaje,'plazo-derivacion-'.$d->id.'-'.$id.'-'.$fecha,$d->id);
   }
  });
  Requerimiento::whereNotNull('fecha_limite_interna')->whereNotIn('estado',['respondido','finalizado'])->where('etapa_flujo','!=','cerrado')->whereDate('fecha_limite_interna','<=',$hoy->copy()->addDays(5)->toDateString())->chunkById(100,function($items)use($hoy,$fecha){
   foreach($items as $r){
    $dias=(int)$hoy->diffInDays(\Carbon\Carbon::parse($r->fecha_limite_interna->toDateString(),'America/Santiago'),false);
    if($dias>0&&!in_array($dias,[5,3,1],true))continue;
    $rol=$r->area==='juridica'?'direccion_juridica':'direccion_control';
    foreach(User::where('activo',true)->where('rol',$rol)->pluck('id') as $id) AvisosCgr::crear($id,$r,'plazo_interno',$dias<0?'Plazo interno vencido':($dias===0?'Plazo interno vence hoy':'Próximo plazo interno'),$r->folio.' · Fecha límite interna: '.$r->fecha_limite_interna->format('d/m/Y').' · Días corridos restantes: '.$dias,'plazo-interno-'.$r->id.'-'.$id.'-'.$fecha);
   }
  });
  $this->info('Revisión de plazos internos finalizada.');return self::SUCCESS;
 }
}
