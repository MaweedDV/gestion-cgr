<?php
namespace App\Http\Controllers;
use App\Models\{Derivacion,Requerimiento,Unidad,User};
use App\Services\AvisosCgr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class DerivacionController extends Controller {
 public static function rolResponsable(Requerimiento $r): string {return $r->area==='juridica'?'direccion_juridica':'direccion_control';}
 public static function puedeDerivar(Requerimiento $r, User $u): bool {
  return $u->activo && $u->rol===self::rolResponsable($r) && $r->estado!=='finalizado' && in_array($r->etapa_flujo,$r->area==='juridica'?['analisis','plazo_definido','esperando_antecedentes']:['seguimiento'],true);
 }
 public function index(Request $request){
  $u=$request->user(); $q=Derivacion::with(['requerimiento','unidad','emisor','receptor'])->whereHas('requerimiento');
  if($u->rol==='unidad') { $q->where('unidad_id',$u->unidad_id ?? 0)->whereHas('unidad',fn($x)=>$x->where('activa',true)); }
  elseif(in_array($u->rol,['direccion_control','direccion_juridica'],true)) $q->where('direccion_origen',$u->rol);
  else abort_unless($u->rol==='administrador',403);
  $items=$q->latest()->paginate(20);
  return view('derivaciones.index',compact('items'));
 }
 public function create(Request $request, Requerimiento $requerimiento){
  abort_unless(self::puedeDerivar($requerimiento,$request->user()),403);
  $unidades=Unidad::where('activa',true)->whereHas('funcionarios',fn($q)=>$q->where('rol','unidad')->where('activo',true))->whereNotIn('id',$requerimiento->derivaciones()->select('unidad_id'))->orderBy('nombre')->get();
  return view('derivaciones.create',compact('requerimiento','unidades'));
 }
 public function store(Request $request, Requerimiento $requerimiento){
  abort_unless(self::puedeDerivar($requerimiento,$request->user()),403);
  $v=$request->validate(['destinos'=>'required|array|min:1|max:100','destinos.*.unidad_id'=>'required|integer|distinct|exists:unidades,id','destinos.*.fecha_limite'=>'required|date_format:Y-m-d','destinos.*.instrucciones'=>'required|string|max:4000']);
  DB::transaction(function()use($request,$requerimiento,$v){
   $r=Requerimiento::whereKey($requerimiento->id)->lockForUpdate()->firstOrFail();
   abort_unless(self::puedeDerivar($r,$request->user()),403);
   if(!$r->fecha_limite_interna) throw ValidationException::withMessages(['destinos'=>'Debe existir un plazo interno general antes de derivar.']);
   foreach($v['destinos'] as $i=>$destino){
    $unidad=Unidad::whereKey($destino['unidad_id'])->where('activa',true)->first();
    $usuarios=$unidad?->funcionarios()->where('rol','unidad')->where('activo',true)->get();
    if(!$unidad || !$usuarios->count() || $r->derivaciones()->where('unidad_id',$unidad->id)->exists()) throw ValidationException::withMessages(["destinos.$i.unidad_id"=>'Unidad no disponible, sin funcionarios activos o ya derivada.']);
    $fecha=$destino['fecha_limite'];
    if($fecha<now('America/Santiago')->toDateString() || $fecha>$r->fecha_limite_interna->toDateString() || ($r->fecha_limite && $fecha>$r->fecha_limite->toDateString())) throw ValidationException::withMessages(["destinos.$i.fecha_limite"=>'El plazo debe ser desde hoy y no superar el plazo interno ni el oficial CGR.']);
    $d=$r->derivaciones()->create($destino+['enviado_por'=>$request->user()->id,'direccion_origen'=>$request->user()->rol,'estado'=>'enviada']);
    foreach($usuarios as $u) AvisosCgr::crear($u->id,null,'derivacion','Nueva derivación CGR','Expediente '.$r->folio.'. Fecha límite: '.$fecha.'. Revise su bandeja de derivaciones.','derivacion-'.$d->id.'-'.$u->id,$d->id);
    $r->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'derivacion_unidad','observaciones'=>'Derivación #'.$d->id.' a '.$unidad->nombre.'; plazo '.$fecha]);
   }
   if($r->area==='juridica' && in_array($r->etapa_flujo,['analisis','plazo_definido'],true)){
    $origen=$r->etapa_flujo;
    $r->update(['etapa_flujo'=>'esperando_antecedentes','estado'=>'derivado']);
    $r->movimientosFlujo()->create(['usuario_id'=>$request->user()->id,'accion'=>'derivar','etapa_origen'=>$origen,'etapa_destino'=>'esperando_antecedentes','observacion'=>'Derivaciones individuales registradas','fecha_actuacion'=>now('America/Santiago')->toDateString()]);
   }
  });
  return redirect()->route('requerimientos.show',$requerimiento)->with('ok','Derivaciones registradas y avisos internos generados.');
 }
 public function recibir(Request $request, Derivacion $derivacion){
  $u=$request->user();
  DB::transaction(function()use($u,$derivacion){
   $d=Derivacion::whereKey($derivacion->id)->lockForUpdate()->firstOrFail();
   abort_unless($u->rol==='unidad' && (int)$u->unidad_id===(int)$d->unidad_id && $d->unidad->activa && $d->requerimiento && $d->requerimiento->estado!=='finalizado',403);
   if($d->estado!=='enviada') return;
   $d->update(['estado'=>'recibida','recibida_por'=>$u->id,'recibida_el'=>now()]);
   $d->requerimiento->actuaciones()->create(['usuario_id'=>$u->id,'accion'=>'recepcion_derivacion','observaciones'=>'Recepción de derivación #'.$d->id]);
   AvisosCgr::crear($d->enviado_por,$d->requerimiento,'recepcion_derivacion','Derivación recibida',$d->unidad->nombre.' confirmó recepción.','recepcion-derivacion-'.$d->id,$d->id);
  });
  return back()->with('ok','Recepción confirmada.');
 }
}
