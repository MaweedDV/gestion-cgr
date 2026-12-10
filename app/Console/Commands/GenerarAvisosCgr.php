<?php
namespace App\Console\Commands;
use App\Models\Requerimiento;
use App\Services\AvisosCgr;
use Illuminate\Console\Command;
class GenerarAvisosCgr extends Command {
 protected $signature='cgr:generar-avisos';
 protected $description='Genera avisos internos de vencimiento de expedientes CGR';
 public function handle(): int {
  $hoy=now('America/Santiago')->startOfDay(); $generados=0;
  Requerimiento::query()->whereNotNull('fecha_limite')
   ->whereNotIn('estado',['respondido','finalizado'])
   ->whereDate('fecha_limite','<=',$hoy->copy()->addDays(7))
   ->whereNotNull('responsable_id')->chunkById(100,function($items) use($hoy,&$generados) {
    foreach($items as $r) {
     $dias=$hoy->diffInDays(\Carbon\Carbon::parse($r->fecha_limite->toDateString(),'America/Santiago'),false);
     $dias=(int) round($dias);
     if($dias>7) continue;
     $tipo=$dias<0?'vencido':($dias===0?'vence_hoy':'proximo_vencimiento');
     // Avisos solo los días 7, 5, 3, 1, 0; vencidos, uno por día hasta resolución.
     if($dias>0 && !in_array($dias,[7,5,3,1],true)) continue;
     $fecha=$hoy->toDateString();
     $clave='plazo-'.$r->id.'-'.$r->responsable_id.'-'.$fecha;
     AvisosCgr::crear($r->responsable_id,$r,$tipo,
       $dias<0?'Requerimiento vencido':($dias===0?'Vence hoy':'Plazo próximo'),
       $r->folio.' · '.$r->asunto.' · vence '.$r->fecha_limite->format('d/m/Y'),$clave);
     $generados++;
    }
   });
  $this->info('Expedientes evaluados y avisos generados (posibles duplicados omitidos): '.$generados);
  return self::SUCCESS;
 }
}
