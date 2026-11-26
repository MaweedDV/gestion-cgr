<?php
namespace App\Http\Controllers;

use App\Models\{Requerimiento, Actuacion, DocumentoCgr, Prorroga, User};
use App\Services\FlujoCgr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RequerimientoController extends Controller
{
    private const AREAS = ['control','juridica','siad'];
    private const TIPOS = ['preinforme','informe_final','oficio_conocimiento','oficio','ventanilla_unica','seo','circular_siad'];
    private const ESTADOS = ['recibido','analisis','derivado','en_respuesta','revision','complemento','firma','respondido','seguimiento','finalizado'];
    private const TRANSICIONES = [
        'recibido'=>['analisis'], 'analisis'=>['derivado','en_respuesta'],
        'derivado'=>['en_respuesta','seguimiento'], 'en_respuesta'=>['revision','complemento'],
        'revision'=>['complemento','firma'], 'complemento'=>['en_respuesta','revision'],
        'firma'=>['respondido','revision'], 'respondido'=>['seguimiento','finalizado'],
        'seguimiento'=>['en_respuesta','finalizado'], 'finalizado'=>[]
    ];
    private function autorizado(Request $request, Requerimiento $r, bool $escritura=false): void
    {
        $u=$request->user();
        abort_unless($u && $u->activo, 403);
        if(in_array($u->rol,['administrador','direccion_control','direccion_juridica'],true)) return;
        abort_unless($r->responsable_id === $u->id || $r->creado_por === $u->id,403);
        if($escritura) abort_if($r->estado==='finalizado',403);
    }
    public function index(Request $request)
    {
        $q=Requerimiento::with('responsable')->latest();
        if(!in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica'],true))
            $q->where(fn($x)=>$x->where('responsable_id',$request->user()->id)->orWhere('creado_por',$request->user()->id));
        if($request->filled('area')) $q->where('area',$request->area);
        if($request->filled('estado')) $q->where('estado',$request->estado);
        if($request->filled('buscar')) $q->where(fn($x)=>$x->where('folio','like','%'.$request->buscar.'%')->orWhere('asunto','like','%'.$request->buscar.'%')->orWhere('numero_oficio','like','%'.$request->buscar.'%'));
        $items=$q->paginate(15)->withQueryString();
        return view('requerimientos.index',compact('items'));
    }
    public function create(Request $request)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica'],true),403);
        $usuarios=User::where('activo',true)->orderBy('name')->get();
        return view('requerimientos.create',compact('usuarios'));
    }
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica'],true),403);
        $v=$request->validate([
           'numero_oficio'=>'nullable|string|max:100','area'=>['required',Rule::in(self::AREAS)],
           'tipo'=>['required',Rule::in(self::TIPOS)],'asunto'=>'required|string|max:255',
           'descripcion'=>'nullable|string','fecha_recepcion'=>'required|date',
           'fecha_limite'=>'nullable|date|after_or_equal:fecha_recepcion',
           'fecha_limite_interna'=>'nullable|date|after_or_equal:fecha_recepcion',
           'prioridad'=>['required',Rule::in(['normal','alta','urgente'])],
           'responsable_id'=>'nullable|exists:users,id','unidad_responsable'=>'nullable|string|max:150'
        ]);
        $areaEsperada=match($v['tipo']) {
            'oficio','ventanilla_unica','seo'=>'juridica',
            'circular_siad'=>'siad',
            default=>'control'
        };
        if($v['area']!==$areaEsperada) throw ValidationException::withMessages(['area'=>'El tipo seleccionado no corresponde al área indicada.']);
        $r=DB::transaction(function()use($v,$request){
            $r=Requerimiento::create($v+['folio'=>'CGR-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),'creado_por'=>$request->user()->id]);
            $r->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'creacion','estado_nuevo'=>'recibido','observaciones'=>'Ingreso inicial']);
            return $r;
        });
        if ($r->responsable_id) {
            \App\Services\AvisosCgr::asignacion($r, $r->responsable_id);
        }
        return redirect()->route('requerimientos.show',$r)->with('ok','Requerimiento registrado.');
    }
    public function show(Request $request, Requerimiento $requerimiento)
    {
        $this->autorizado($request,$requerimiento);
        $requerimiento->load(['actuaciones.usuario','documentos','prorrogas','responsable','movimientosFlujo.usuario']);
        $usuarios=User::where('activo',true)->orderBy('name')->get();
        $accionesFlujo=FlujoCgr::acciones($requerimiento,$request->user());
        return view('requerimientos.show',compact('requerimiento','usuarios','accionesFlujo'));
    }
    public function cambiarEstado(Request $request, Requerimiento $requerimiento)
    {
        $this->autorizado($request,$requerimiento,true);
        $v=$request->validate(['estado'=>['required',Rule::in(self::ESTADOS)],'observaciones'=>'required|string|max:4000','fecha_respuesta'=>'nullable|date']);
        abort_unless(in_array($v['estado'],self::TRANSICIONES[$requerimiento->estado]??[],true),422,'Transición no permitida.');
        if($v['estado']==='respondido') abort_unless(!empty($v['fecha_respuesta']),422,'Indique fecha de respuesta.');
        DB::transaction(function()use($requerimiento,$request,$v){
           $anterior=$requerimiento->estado;
           $datos=['estado'=>$v['estado']];
           if(!empty($v['fecha_respuesta'])) $datos['fecha_respuesta']=$v['fecha_respuesta'];
           $requerimiento->update($datos);
           $requerimiento->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'cambio_estado','estado_anterior'=>$anterior,'estado_nuevo'=>$v['estado'],'observaciones'=>$v['observaciones']]);
        });
        return back()->with('ok','Estado actualizado.');
    }
    public function asignar(Request $request, Requerimiento $requerimiento)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica'],true),403);
        abort_if($requerimiento->etapa_flujo==='cerrado',403);
        $v=$request->validate(['responsable_id'=>['required',Rule::exists('users','id')->where('activo',true)],'unidad_responsable'=>'required|string|max:150','observaciones'=>'nullable|string|max:4000']);
        $responsableAnterior = $requerimiento->responsable_id;
        DB::transaction(function()use($request,$requerimiento,$v){
          $requerimiento->update(['responsable_id'=>$v['responsable_id'],'unidad_responsable'=>$v['unidad_responsable']]);
          $requerimiento->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'asignacion','estado_anterior'=>$requerimiento->estado,'estado_nuevo'=>$requerimiento->estado,'observaciones'=>$v['observaciones']??'Nueva asignación de responsable']);
        });
        if ($requerimiento->responsable_id && $requerimiento->responsable_id !== $responsableAnterior) {
            \App\Services\AvisosCgr::asignacion($requerimiento, $requerimiento->responsable_id);
        }
        return back()->with('ok','Responsable asignado.');
    }
    public function subirDocumento(Request $request, Requerimiento $requerimiento)
    {
        $this->autorizado($request,$requerimiento,true);
        $v=$request->validate(['archivo'=>'required|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg|max:10240']);
        $f=$v['archivo'];$ruta=$f->store('cgr/'.$requerimiento->id,'local');
        $requerimiento->documentos()->create(['subido_por'=>$request->user()->id,'nombre_original'=>$f->getClientOriginalName(),'ruta_privada'=>$ruta,'mime'=>$f->getMimeType(),'tamano'=>$f->getSize()]);
        $requerimiento->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'adjunto','observaciones'=>'Archivo agregado']);
        return back()->with('ok','Archivo guardado.');
    }
    public function descargar(Request $request, DocumentoCgr $documento)
    {
        $r=Requerimiento::findOrFail($documento->requerimiento_id);
        $this->autorizado($request,$r);
        abort_unless(Storage::disk('local')->exists($documento->ruta_privada),404);
        return Storage::disk('local')->download($documento->ruta_privada,$documento->nombre_original);
    }
    public function solicitarProrroga(Request $request, Requerimiento $requerimiento)
    {
        $this->autorizado($request,$requerimiento,true);
        $v=$request->validate(['nueva_fecha_solicitada'=>'required|date|after:today','motivo'=>'required|string|max:4000']);
        $requerimiento->prorrogas()->create($v+['solicitado_por'=>$request->user()->id]);
        $requerimiento->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'solicitud_prorroga','observaciones'=>$v['motivo']]);
        return back()->with('ok','Solicitud de prórroga registrada; no modifica el plazo hasta su aprobación.');
    }
    public function resolverProrroga(Request $request, Prorroga $prorroga)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica'],true),403);
        $v=$request->validate(['estado'=>['required',Rule::in(['aprobada','rechazada'])],'nueva_fecha_aprobada'=>'required_if:estado,aprobada|nullable|date','observaciones'=>'required|string|max:4000']);
        abort_unless($prorroga->estado==='solicitada',422);
        DB::transaction(function()use($prorroga,$request,$v){
          $r=Requerimiento::findOrFail($prorroga->requerimiento_id);
          $prorroga->update(['estado'=>$v['estado'],'nueva_fecha_aprobada'=>$v['estado']==='aprobada'?$v['nueva_fecha_aprobada']:null]);
          if($v['estado']==='aprobada') $r->update(['fecha_limite'=>$v['nueva_fecha_aprobada']]);
          $r->actuaciones()->create(['usuario_id'=>$request->user()->id,'accion'=>'resolucion_prorroga','observaciones'=>$v['observaciones'].' ('.$v['estado'].')']);
        });
        return back()->with('ok','Prórroga resuelta.');
    }
}
