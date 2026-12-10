<?php
namespace App\Http\Controllers;
use App\Models\{Derivacion,Requerimiento,User};
use App\Services\AvisosCgr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class RespuestaDerivacionController extends Controller {
 public static function esUnidad(Derivacion $d, User $u): bool {
  return $u->activo && $u->rol==='unidad' && (int)$u->unidad_id===(int)$d->unidad_id && $d->unidad->activa;
 }
 public static function esDireccion(Derivacion $d, User $u): bool {
  return $u->activo && $d->requerimiento && $u->rol===$d->direccion_origen && $u->rol===DerivacionController::rolResponsable($d->requerimiento);
 }
 public static function puedeVer(Derivacion $d, User $u): bool {
  return $d->requerimiento && $u->activo && ($u->rol==='administrador'||self::esUnidad($d,$u)||self::esDireccion($d,$u));
 }
 private function abierta(Derivacion $d): bool {return $d->requerimiento && $d->requerimiento->estado!=='finalizado' && $d->requerimiento->etapa_flujo!=='cerrado';}
 private function bloquear(Derivacion $d): Derivacion {
  Requerimiento::whereKey($d->requerimiento_id)->lockForUpdate()->firstOrFail();
  return Derivacion::whereKey($d->id)->lockForUpdate()->firstOrFail();
 }
 private function historial(Derivacion $d, User $u, string $accion, string $texto): void {
  $d->requerimiento->actuaciones()->create(['usuario_id'=>$u->id,'accion'=>$accion,'observaciones'=>'Derivación #'.$d->id.': '.$texto]);
 }
 private function avisarUnidad(Derivacion $d,string $tipo,string $titulo,string $mensaje): int {
  $n=0; $clave=(string)Str::uuid();
  foreach($d->unidad->funcionarios()->where('activo',true)->where('rol','unidad')->get() as $u){
   AvisosCgr::crear($u->id,null,$tipo,$titulo,$d->requerimiento->folio.' — '.$mensaje,$clave.'-'.$u->id,$d->id); $n++;
  } return $n;
 }
 private function avisarDireccion(Derivacion $d,string $mensaje): void {
  $clave=(string)Str::uuid();
  foreach(User::where('activo',true)->where('rol',$d->direccion_origen)->get() as $u){
   AvisosCgr::crear($u->id,$d->requerimiento,'respuesta_derivacion','Respuesta de unidad',$d->unidad->nombre.' — '.$mensaje,$clave.'-'.$u->id,$d->id);
  }
 }
 public function show(Request $request,Derivacion $derivacion){
  abort_unless(self::puedeVer($derivacion,$request->user()),403);
  $derivacion->load(['requerimiento','unidad','respuestas.documentos','respuestas.autor','respuestas.revisor']);
  return view('derivaciones.show',['d'=>$derivacion,'esUnidad'=>self::esUnidad($derivacion,$request->user()),'esDireccion'=>self::esDireccion($derivacion,$request->user()),'abierta'=>$this->abierta($derivacion)]);
 }
 public function responder(Request $request,Derivacion $derivacion){
  $u=$request->user(); abort_unless(self::esUnidad($derivacion,$u),403);
  $v=$request->validate(['mensaje'=>'required|string|max:10000','archivos'=>'required|array|min:1|max:5','archivos.*'=>'required|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg|max:10240']);
  $rutas=[];
  try { DB::transaction(function()use($derivacion,$u,$v,&$rutas){
   $d=$this->bloquear($derivacion); abort_unless(self::esUnidad($d,$u)&&$this->abierta($d),403);
   abort_unless(in_array($d->estado,['recibida','observada'],true),422,'Confirme recepción o espere la revisión de su respuesta.');
   $respuesta=$d->respuestas()->create(['usuario_id'=>$u->id,'mensaje'=>$v['mensaje'],'estado'=>'respondida']);
   foreach($v['archivos'] as $f){
    $ruta=$f->store('cgr/'.$d->requerimiento_id.'/derivaciones/'.$d->id,'local');
    if(!$ruta) throw new \RuntimeException('No se pudo almacenar el documento.');
    $rutas[]=$ruta;
    $d->requerimiento->documentos()->create(['subido_por'=>$u->id,'nombre_original'=>$f->getClientOriginalName(),'ruta_privada'=>$ruta,'mime'=>$f->getMimeType(),'tamano'=>$f->getSize(),'respuesta_derivacion_id'=>$respuesta->id]);
   }
   $d->update(['estado'=>'respondida']); $this->historial($d,$u,'respuesta_derivacion','Respuesta #'.$respuesta->id.' recibida.'); $this->avisarDireccion($d,'Respuesta disponible para revisión.');
  }); } catch(\Throwable $e){Storage::disk('local')->delete($rutas);throw $e;}
  return back()->with('ok','Respuesta y documentos enviados.');
 }
 public function revisar(Request $request,Derivacion $derivacion){
  $u=$request->user(); abort_unless(self::esDireccion($derivacion,$u),403);
  $v=$request->validate(['respuesta_id'=>'required|integer','decision'=>'required|in:aceptada,observada','observaciones'=>'required|string|max:4000']);
  DB::transaction(function()use($derivacion,$u,$v){
   $d=$this->bloquear($derivacion);abort_unless(self::esDireccion($d,$u)&&$this->abierta($d),403);
   $r=$d->respuestas()->first();abort_unless($d->estado==='respondida' && $r && $r->id===(int)$v['respuesta_id'] && $r->estado==='respondida',422,'La respuesta ya no está pendiente de revisión.');
   $r->update(['estado'=>$v['decision'],'observaciones'=>$v['observaciones'],'revisado_por'=>$u->id,'revisada_el'=>now()]);
   $d->update(['estado'=>$v['decision']]);$this->historial($d,$u,'revision_derivacion',$v['decision'].'; respuesta #'.$r->id);
   $this->avisarUnidad($d,'revision_derivacion','Respuesta '.$v['decision'],'Consulte las observaciones en su bandeja.');
  });return back()->with('ok','Revisión registrada.');
 }
 public function anular(Request $request,Derivacion $derivacion){
  $u=$request->user();abort_unless(self::esDireccion($derivacion,$u),403);
  $v=$request->validate(['motivo'=>'required|string|max:4000']);
  DB::transaction(function()use($derivacion,$u,$v){
   $d=$this->bloquear($derivacion);abort_unless(self::esDireccion($d,$u)&&$this->abierta($d),403);
   abort_unless(!in_array($d->estado,['aceptada','anulada'],true),422);
   $d->update(['estado'=>'anulada','motivo_anulacion'=>$v['motivo']]);$this->historial($d,$u,'anulacion_derivacion',$v['motivo']);$this->avisarUnidad($d,'anulacion_derivacion','Derivación anulada','Consulte el motivo en su bandeja.');
  });return back()->with('ok','Derivación anulada sin eliminar antecedentes.');
 }
 public function recordar(Request $request,Requerimiento $requerimiento){
  $u=$request->user();abort_unless($u->activo && $u->rol===DerivacionController::rolResponsable($requerimiento),403);
  $v=$request->validate(['derivacion_id'=>'nullable|integer']);
  $n=DB::transaction(function()use($requerimiento,$u,$v){
   $r=Requerimiento::whereKey($requerimiento->id)->lockForUpdate()->firstOrFail();abort_unless($r->estado!=='finalizado'&&$r->etapa_flujo!=='cerrado'&&$u->rol===DerivacionController::rolResponsable($r),403);
   $q=$r->derivaciones()->whereIn('estado',['enviada','recibida','observada'])->where('direccion_origen',$u->rol)->whereHas('unidad',fn($x)=>$x->where('activa',true));
   if(!empty($v['derivacion_id']))$q->whereKey($v['derivacion_id']);
   $n=0;foreach($q->lockForUpdate()->get() as $d){
    if($d->ultimo_recordatorio_el && $d->ultimo_recordatorio_el->gt(now()->subMinutes(30)))continue;
    $enviados=$this->avisarUnidad($d,'recordatorio_derivacion','Recordatorio de plazo','Fecha límite: '.$d->fecha_limite->format('d/m/Y').'. Días corridos restantes: '.$d->diasRestantes().'.');
    if($enviados){$d->update(['ultimo_recordatorio_el'=>now()]);$this->historial($d,$u,'recordatorio_derivacion','Avisos internos generados: '.$enviados);$n+=$enviados;}
   }return $n;
  });return back()->with('ok',$n.' avisos internos generados. Se omiten los recordatorios repetidos en 30 minutos.');
 }
}
