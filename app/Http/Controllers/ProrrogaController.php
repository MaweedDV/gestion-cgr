<?php
namespace App\Http\Controllers;
use App\Models\{Prorroga,Derivacion,Requerimiento,User};
use App\Services\AvisosCgr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
class ProrrogaController extends Controller {
 public static function direccion(Requerimiento $r,User $u): bool {return $u->activo && $u->rol===DerivacionController::rolResponsable($r);}
 public static function abierta(Requerimiento $r): bool {return !in_array($r->estado,['finalizado','respondido'],true)&&!in_array($r->etapa_flujo,['cerrado','despacho_pendiente'],true);}
 public static function puedeVer(Prorroga $p,User $u): bool {
  return $p->requerimiento && $u->activo && ($p->derivacion_id?($p->derivacion && RespuestaDerivacionController::puedeVer($p->derivacion,$u)):($u->rol==='administrador'||self::direccion($p->requerimiento,$u)));
 }
 private function validarFecha($fecha,$actual,?Derivacion $d,Requerimiento $r): void {
  if(!$actual || $fecha <= $actual->toDateString() || $fecha < now('America/Santiago')->toDateString() || ($d && (!$r->fecha_limite_interna || $fecha>$r->fecha_limite_interna->toDateString() || ($r->fecha_limite && $fecha>$r->fecha_limite->toDateString())))) throw ValidationException::withMessages(['fecha'=>'La ampliación debe superar el plazo vigente, no ser anterior a hoy y, si es interna, respetar los plazos superiores.']);
 }
 private function archivo($f,Requerimiento $r,array &$rutas): string {
  $ruta=$f->store('cgr/'.$r->id.'/prorrogas','local'); if(!$ruta) throw new \RuntimeException('No se pudo guardar el respaldo.'); $rutas[]=$ruta; return $ruta;
 }
 public function interna(Request $request,Derivacion $derivacion){return $this->solicitar($request,$derivacion->requerimiento,$derivacion);}
 public function oficial(Request $request,Requerimiento $requerimiento){return $this->solicitar($request,$requerimiento,null);}
 private function solicitar(Request $request,Requerimiento $r,?Derivacion $d){
  $u=$request->user(); abort_unless($d?RespuestaDerivacionController::esUnidad($d,$u):self::direccion($r,$u),403);
  $v=$request->validate(['nueva_fecha_solicitada'=>'required|date_format:Y-m-d','motivo'=>'required|string|max:4000','respaldo'=>'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg|max:10240']); $rutas=[];
  try{DB::transaction(function()use($r,$d,$u,$v,&$rutas){
   $r=Requerimiento::whereKey($r->id)->lockForUpdate()->firstOrFail();
   if($d) $d=Derivacion::whereKey($d->id)->lockForUpdate()->firstOrFail();
   abort_unless(self::abierta($r)&&($d?(RespuestaDerivacionController::esUnidad($d,$u)&&in_array($d->estado,['recibida','observada'],true)):self::direccion($r,$u)),403);
   $actual=$d?$d->fecha_limite:$r->fecha_limite; $this->validarFecha($v['nueva_fecha_solicitada'],$actual,$d,$r);
   abort_if($r->prorrogas()->where('derivacion_id',$d?->id)->where('estado','solicitada')->exists(),422,'Ya existe una solicitud pendiente para este plazo.');
   $datos=['derivacion_id'=>$d?->id,'solicitado_por'=>$u->id,'fecha_anterior'=>$actual->toDateString(),'nueva_fecha_solicitada'=>$v['nueva_fecha_solicitada'],'motivo'=>$v['motivo'],'estado'=>'solicitada'];
   if(isset($v['respaldo'])){$datos['ruta_respaldo']=$this->archivo($v['respaldo'],$r,$rutas);$datos['nombre_respaldo']=$v['respaldo']->getClientOriginalName();}
   $p=$r->prorrogas()->create($datos); $this->historial($r,$u,$p,'solicitud_prorroga','Fecha solicitada: '.$v['nueva_fecha_solicitada']);
   foreach(User::where('activo',true)->where('rol',DerivacionController::rolResponsable($r))->get() as $dest) $this->aviso($dest,$r,$p,'solicitud','Solicitud de prórroga pendiente');
  });}catch(\Throwable $e){Storage::disk('local')->delete($rutas);throw $e;} return back()->with('ok','Solicitud registrada. El plazo vigente no cambia.');
 }
 public function resolver(Request $request,Prorroga $prorroga){
  $u=$request->user();abort_unless($prorroga->requerimiento && self::direccion($prorroga->requerimiento,$u),403);
  $v=$request->validate(['estado'=>'required|in:aprobada,rechazada','nueva_fecha_aprobada'=>'required_if:estado,aprobada|nullable|date_format:Y-m-d','observaciones'=>'required|string|max:4000','referencia_oficial'=>'nullable|string|max:255','resolucion'=>'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg|max:10240']); $rutas=[];
  try{DB::transaction(function()use($prorroga,$u,$v,&$rutas){
   $r=Requerimiento::whereKey($prorroga->requerimiento_id)->lockForUpdate()->firstOrFail();
   $d=$prorroga->derivacion_id?Derivacion::whereKey($prorroga->derivacion_id)->lockForUpdate()->firstOrFail():null;
   $p=Prorroga::whereKey($prorroga->id)->lockForUpdate()->firstOrFail();
   abort_unless(self::direccion($r,$u)&&self::abierta($r),403);abort_unless($p->estado==='solicitada',422,'La solicitud ya fue resuelta.');
   if($d) abort_unless(RespuestaDerivacionController::esDireccion($d,$u),403);
   if(!$d && (empty($v['referencia_oficial'])||empty($v['resolucion']))) throw ValidationException::withMessages(['resolucion'=>'La resolución CGR requiere referencia oficial y documento de respaldo.']);
   $actual=$d?$d->fecha_limite:$r->fecha_limite;
   if($v['estado']==='aprobada'){
    if($d) abort_unless($d->pendienteUnidad(),422,'La unidad ya no tiene una respuesta pendiente. Puede rechazar la solicitud dejando constancia.');
    $this->validarFecha($v['nueva_fecha_aprobada'],$actual,$d,$r);
    ($d??$r)->update(['fecha_limite'=>$v['nueva_fecha_aprobada']]);
   }
   $datos=['estado'=>$v['estado'],'nueva_fecha_aprobada'=>$v['estado']==='aprobada'?$v['nueva_fecha_aprobada']:null,'fecha_anterior'=>$p->fecha_anterior?->toDateString()??$actual?->toDateString(),'resuelto_por'=>$u->id,'resuelto_el'=>now(),'observaciones_resolucion'=>$v['observaciones'],'referencia_oficial'=>$d?null:($v['referencia_oficial']??null)];
   if(isset($v['resolucion'])){$datos['ruta_resolucion']=$this->archivo($v['resolucion'],$r,$rutas);$datos['nombre_resolucion']=$v['resolucion']->getClientOriginalName();}
   $p->update($datos); $this->historial($r,$u,$p,'resolucion_prorroga',$v['estado'].'; plazo previo a resolución: '.($actual?->toDateString()??'sin fecha').'; nuevo plazo: '.($datos['nueva_fecha_aprobada']??'sin cambio'));
   $destinos=$d?User::where('activo',true)->where('rol','unidad')->where('unidad_id',$d->unidad_id):User::where('activo',true)->where('rol',DerivacionController::rolResponsable($r));
   foreach($destinos->get() as $dest) $this->aviso($dest,$r,$p,'resolucion','Prórroga '.$v['estado']);
  });}catch(\Throwable $e){Storage::disk('local')->delete($rutas);throw $e;} return back()->with('ok','Resolución registrada.');
 }
 private function historial(Requerimiento $r,User $u,Prorroga $p,string $accion,string $texto): void {$r->actuaciones()->create(['usuario_id'=>$u->id,'accion'=>$accion,'observaciones'=>'Prórroga #'.$p->id.' ('.($p->derivacion_id?'interna, derivación #'.$p->derivacion_id:'oficial CGR').'): '.$texto]);}
 private function aviso(User $u,Requerimiento $r,Prorroga $p,string $evento,string $titulo): void {AvisosCgr::crear($u->id,$p->derivacion_id?null:$r,'prorroga_'.$evento,$titulo,$r->folio.' · Prórroga #'.$p->id.'. Consulte el expediente o la derivación.','prorroga-'.$p->id.'-'.$evento.'-'.$u->id,$p->derivacion_id);}
 public function descargar(Request $request,Prorroga $prorroga,string $tipo){abort_unless(self::puedeVer($prorroga,$request->user()),403);abort_unless(in_array($tipo,['respaldo','resolucion'],true),404);$ruta=$prorroga->{'ruta_'.$tipo};abort_unless($ruta&&Storage::disk('local')->exists($ruta),404);return Storage::disk('local')->download($ruta,$prorroga->{'nombre_'.$tipo});}
 public function index(Request $request){$u=$request->user();$q=Prorroga::with(['requerimiento','derivacion.unidad','solicitante','resolutor'])->whereHas('requerimiento');if($u->rol==='unidad'){$q->whereHas('derivacion',fn($x)=>$x->where('unidad_id',$u->unidad_id??0)->whereHas('unidad',fn($y)=>$y->where('activa',true)));}elseif(in_array($u->rol,['direccion_control','direccion_juridica'],true)){$q->whereHas('requerimiento',fn($x)=>$u->rol==='direccion_juridica'?$x->where('area','juridica'):$x->whereIn('area',['control','siad']));$q->where(fn($x)=>$x->whereNull('derivacion_id')->orWhereHas('derivacion',fn($y)=>$y->where('direccion_origen',$u->rol)));}else abort_unless($u->rol==='administrador',403);if($request->filled('estado'))$q->where('estado',$request->estado);$items=$q->orderByRaw("CASE WHEN estado = 'solicitada' THEN 0 ELSE 1 END")->latest()->paginate(20)->withQueryString();return view('prorrogas.index',compact('items'));}
}
