<?php
namespace App\Http\Controllers;
use App\Models\{Requerimiento,User};
use App\Services\AvisosCgr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
class DespachoController extends Controller {
 public static function puedeSolicitar(Requerimiento $r,User $u): bool {
  return $u->activo && $u->rol===DerivacionController::rolResponsable($r) && $r->estado!=='finalizado' && in_array($r->etapa_flujo,$r->area==='juridica'?['envio_pendiente','seguimiento']:['respuesta_registrada'],true);
 }
 public static function puedeFinalizar(Requerimiento $r,User $u): bool {
  return $u->activo && $u->rol==='oficina_partes' && $r->estado!=='finalizado' && $r->etapa_flujo==='despacho_pendiente';
 }
 private function verificarPendientes(Requerimiento $r): void {
  if($r->derivaciones()->whereNotIn('estado',['aceptada','anulada'])->exists() || $r->prorrogas()->where('estado','solicitada')->exists()) throw ValidationException::withMessages(['despacho'=>'Resuelva las derivaciones y prórrogas pendientes antes de continuar.']);
 }
 public function index(Request $request){
  $u=$request->user();abort_unless(in_array($u->rol,['oficina_partes','administrador','direccion_control','direccion_juridica'],true),403);
  $q=Requerimiento::with('responsable')->whereIn('etapa_flujo',['despacho_pendiente','cerrado']);
  if($u->rol==='direccion_control')$q->whereIn('area',['control','siad']);
  if($u->rol==='direccion_juridica')$q->where('area','juridica');
  $items=$q->latest('updated_at')->paginate(20);return view('despachos.index',compact('items'));
 }
 public function solicitar(Request $request,Requerimiento $requerimiento){
  $u=$request->user();abort_unless(self::puedeSolicitar($requerimiento,$u),403);
  $v=$request->validate(['documento_id'=>'required|integer','observacion'=>'required|string|max:4000']);
  DB::transaction(function()use($u,$v,$requerimiento){
   $r=Requerimiento::whereKey($requerimiento->id)->lockForUpdate()->firstOrFail();abort_unless(self::puedeSolicitar($r,$u),403);$this->verificarPendientes($r);
   $doc=$r->documentos()->whereKey($v['documento_id'])->whereNull('respuesta_derivacion_id')->first();
   if(!$doc || !Storage::disk('local')->exists($doc->ruta_privada))throw ValidationException::withMessages(['documento_id'=>'Seleccione la respuesta oficial disponible en el expediente.']);
   $destinos=User::where('activo',true)->where('rol','oficina_partes')->get();
   if($destinos->isEmpty())throw ValidationException::withMessages(['despacho'=>'Debe existir un funcionario activo de Oficina de Partes.']);
   $origen=$r->etapa_flujo;$r->update(['etapa_flujo'=>'despacho_pendiente','estado'=>'firma']);
   $m=$r->movimientosFlujo()->create(['usuario_id'=>$u->id,'accion'=>'solicitar_despacho','etapa_origen'=>$origen,'etapa_destino'=>'despacho_pendiente','observacion'=>$v['observacion'],'documento_cgr_id'=>$doc->id,'fecha_actuacion'=>now('America/Santiago')->toDateString()]);
   $r->actuaciones()->create(['usuario_id'=>$u->id,'accion'=>'solicitar_despacho','observaciones'=>'Respuesta oficial remitida a Oficina de Partes.']);
   foreach($destinos as $dest)AvisosCgr::crear($dest->id,$r,'despacho_solicitado','Despacho oficial pendiente','Expediente '.$r->folio.'. Consulte la bandeja de despachos.','despacho-'.$m->id.'-'.$dest->id);
  });return back()->with('ok','Respuesta remitida a Oficina de Partes.');
 }
 public function finalizar(Request $request,Requerimiento $requerimiento){
  $u=$request->user();abort_unless(self::puedeFinalizar($requerimiento,$u),403);
  $v=$request->validate(['referencia'=>'required|string|max:160','medio'=>'required|in:plataforma_cgr,correo_institucional,oficio_fisico,otro','fecha_envio'=>'required|date_format:Y-m-d|before_or_equal:'.now('America/Santiago')->toDateString(),'comprobante'=>'required|file|mimes:pdf,png,jpg,jpeg|max:10240']);$ruta=null;
  try{DB::transaction(function()use($u,$v,$requerimiento,&$ruta){
   $r=Requerimiento::whereKey($requerimiento->id)->lockForUpdate()->firstOrFail();abort_unless(self::puedeFinalizar($r,$u),403);$this->verificarPendientes($r);
   $sol=$r->movimientosFlujo()->where('accion','solicitar_despacho')->first();$doc=$r->documentos()->whereKey($sol?->documento_cgr_id)->first();
   if(!$doc || !Storage::disk('local')->exists($doc->ruta_privada) || $v['fecha_envio']<$r->fecha_recepcion->toDateString())throw ValidationException::withMessages(['despacho'=>'Verifique la respuesta oficial y la fecha efectiva de envío.']);
   $f=$v['comprobante'];$ruta=$f->store('cgr/'.$r->id.'/despacho','local');if(!$ruta)throw new \RuntimeException('No se pudo guardar el comprobante.');
   $c=$r->documentos()->create(['subido_por'=>$u->id,'nombre_original'=>$f->getClientOriginalName(),'ruta_privada'=>$ruta,'mime'=>$f->getMimeType(),'tamano'=>$f->getSize()]);
   $r->update(['etapa_flujo'=>'cerrado','estado'=>'finalizado','fecha_respuesta'=>$v['fecha_envio'],'enviado_externamente_el'=>$v['fecha_envio'],'referencia_envio_externo'=>$v['referencia']]);
   $m=$r->movimientosFlujo()->create(['usuario_id'=>$u->id,'accion'=>'despacho_y_cierre','etapa_origen'=>'despacho_pendiente','etapa_destino'=>'cerrado','observacion'=>'Medio: '.$v['medio'].'; envío efectivo: '.$v['fecha_envio'],'referencia_externa'=>$v['referencia'],'documento_cgr_id'=>$c->id,'fecha_actuacion'=>now('America/Santiago')->toDateString()]);
   $r->actuaciones()->create(['usuario_id'=>$u->id,'accion'=>'despacho_y_cierre','estado_nuevo'=>'finalizado','observaciones'=>'Despacho oficial registrado y expediente finalizado.']);
   foreach(User::where('activo',true)->where('rol',DerivacionController::rolResponsable($r))->get() as $dest)AvisosCgr::crear($dest->id,$r,'despacho_finalizado','Requerimiento finalizado','Expediente '.$r->folio.'. Oficina de Partes registró el cierre.','cierre-'.$m->id.'-'.$dest->id);
  });}catch(\Throwable $e){if($ruta)Storage::disk('local')->delete($ruta);throw $e;}return back()->with('ok','Despacho registrado y expediente finalizado.');
 }
}
