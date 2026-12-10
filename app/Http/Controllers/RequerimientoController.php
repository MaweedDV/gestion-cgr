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
    private const TIPOS_POR_AREA = [
        'control'=>['preinforme'=>'Preinforme','informe_final'=>'Informe final','oficio_conocimiento'=>'Oficio en conocimiento'],
        'juridica'=>['oficio'=>'Oficio','ventanilla_unica'=>'Observación Ventanilla Única','seo'=>'SEO'],
        'siad'=>['circular_siad'=>'Circular SIAD'],
    ];
    private function areasPermitidas(User $u): array {
        return match($u->rol) {
            'administrador','oficina_partes'=>self::AREAS,
            'direccion_control'=>['control','siad'],
            'direccion_juridica'=>['juridica'],
            default=>[],
        };
    }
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
        if($escritura) abort_if($r->estado==='finalizado' || $r->etapa_flujo==='despacho_pendiente',403);
        if($escritura) abort_unless(in_array($u->rol,['administrador','oficina_partes',DerivacionController::rolResponsable($r)],true),403);
        if(in_array($u->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true)) return;
        abort_unless($r->responsable_id === $u->id || $r->creado_por === $u->id,403);
        if($escritura) abort_if($r->estado==='finalizado',403);
    }
    public function index(Request $request)
    {
        $q=Requerimiento::with('responsable')->latest();
        if(!in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true))
            $q->where(fn($x)=>$x->where('responsable_id',$request->user()->id)->orWhere('creado_por',$request->user()->id));
        if($request->filled('area')) $q->where('area',$request->area);
        if($request->filled('estado')) $q->where('estado',$request->estado);
        if($request->filled('buscar')) $q->where(fn($x)=>$x->where('folio','like','%'.$request->buscar.'%')->orWhere('asunto','like','%'.$request->buscar.'%')->orWhere('numero_oficio','like','%'.$request->buscar.'%'));
        $items=$q->paginate(15)->withQueryString();
        return view('requerimientos.index',compact('items'));
    }
    public function create(Request $request)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true),403);
        $areas=$this->areasPermitidas($request->user());
        $tiposPorArea=array_intersect_key(self::TIPOS_POR_AREA,array_flip($areas));
        $roles= array_values(array_unique(array_map(fn($area)=>$area==='juridica'?'direccion_juridica':'direccion_control',$areas)));
        $usuarios=User::where('activo',true)->whereIn('rol',$roles)->orderBy('name')->get();
        return view('requerimientos.create',compact('usuarios','areas','tiposPorArea'));
    }
    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true),403);
        $v=$request->validate([
           'numero_oficio'=>'nullable|string|max:100','area'=>['required',Rule::in($this->areasPermitidas($request->user()))],
           'tipo'=>['required',Rule::in(array_keys(self::TIPOS_POR_AREA[is_string($request->input('area')) ? $request->input('area') : ''] ?? []))],'asunto'=>'required|string|max:255',
           'descripcion'=>'nullable|string','fecha_recepcion'=>'required|date',
           'fecha_limite'=>'nullable|date|after_or_equal:fecha_recepcion',
           'fecha_limite_interna'=>['required','date','after_or_equal:fecha_recepcion',Rule::when($request->filled('fecha_limite'),'before_or_equal:fecha_limite')],
           'prioridad'=>['required',Rule::in(['normal','alta','urgente'])],
           'responsable_id'=>[Rule::requiredIf($request->user()->rol==='oficina_partes'),'nullable',Rule::exists('users','id')->where('activo',true)->where('rol',$request->input('area')==='juridica'?'direccion_juridica':'direccion_control')],'unidad_responsable'=>'nullable|string|max:150'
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
         $requerimiento->setRelation('documentos',$requerimiento->documentos->filter(fn($doc)=>!$doc->respuesta_derivacion_id || ($doc->respuestaDerivacion?->derivacion && RespuestaDerivacionController::puedeVer($doc->respuestaDerivacion->derivacion,$request->user()))));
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
        abort_unless(in_array($request->user()->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true),403);
        abort_unless(in_array($request->user()->rol,['administrador','oficina_partes',DerivacionController::rolResponsable($requerimiento)],true),403);
        abort_if(in_array($requerimiento->etapa_flujo,['cerrado','despacho_pendiente'],true) || $requerimiento->estado==='finalizado',403);
        if($request->user()->rol==='oficina_partes') abort_unless($requerimiento->etapa_flujo==='recepcion',403);
        $v=$request->validate(['responsable_id'=>['required',Rule::exists('users','id')->where('activo',true)->where('rol',DerivacionController::rolResponsable($requerimiento))],'unidad_responsable'=>'required|string|max:150','observaciones'=>'nullable|string|max:4000']);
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
        if($documento->respuesta_derivacion_id){
            $d=$documento->respuestaDerivacion?->derivacion;
            abort_unless($d && RespuestaDerivacionController::puedeVer($d,$request->user()),403);
        }else $this->autorizado($request,$r);
        abort_unless(Storage::disk('local')->exists($documento->ruta_privada),404);
        return Storage::disk('local')->download($documento->ruta_privada,$documento->nombre_original);
    }
}
