<?php
namespace App\Services;
use App\Models\{Requerimiento, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Etapas sugeridas a partir de los diagramas Bizagi. No ejecuta integraciones externas. */
class FlujoCgr {
    private const J = ['administrador','direccion_juridica'];
    private const C = ['administrador','direccion_control'];
    private const U = ['administrador','direccion_juridica','direccion_control','unidad'];
    private const A = ['administrador'];

    // [origen, destino, perfiles, exige documento, exige referencia externa]
    private const JURIDICA = [
        'analizar' => ['recepcion','analisis',self::J,false,false],
        'recordar' => ['esperando_antecedentes','esperando_antecedentes',self::J,false,false],
        'recibir_antecedentes' => ['esperando_antecedentes','redaccion',self::U,true,false],
        'preparar_respuesta' => ['redaccion','revision',self::J,true,false],
        'devolver_correcciones' => ['revision','redaccion',self::J,false,false],
        'aprobar_revision' => ['revision','firma_pendiente',self::J,false,false],
        'registrar_firma' => ['firma_pendiente','envio_pendiente',self::J,true,false],
        'registrar_envio' => ['envio_pendiente','seguimiento',self::J,true,true],
        'cerrar' => ['seguimiento','cerrado',self::J,false,false],
    ];
    private const CONTROL = [
        'iniciar_seguimiento'=>['recepcion','seguimiento',self::C,false,false],
        'recordar'=>['seguimiento','seguimiento',self::C,false,false],
        'registrar_respuesta'=>['seguimiento','respuesta_registrada',self::C,true,false],
        'registrar_memorando'=>['seguimiento','memo_firma_pendiente',self::C,true,false],
        'registrar_firma_memo'=>['memo_firma_pendiente','memo_envio_pendiente',self::C,true,false],
        'registrar_envio_memo'=>['memo_envio_pendiente','seguimiento',self::C,true,true],
        'continuar_seguimiento'=>['respuesta_registrada','seguimiento',self::C,false,false],
        'cerrar'=>['respuesta_registrada','cerrado',self::C,false,false],
    ];
    private const SIAD = [
        'registrar_circular'=>['recepcion','incorporado',self::C,true,false],
        'iniciar_seguimiento'=>['incorporado','seguimiento',self::C,false,false],
        'registrar_reporte'=>['seguimiento','reporte_emitido',self::C,true,false],
        'continuar_seguimiento'=>['reporte_emitido','seguimiento',self::C,false,false],
        'registrar_respuesta'=>['seguimiento','respuesta_registrada',self::C,true,false],
        'registrar_memorando'=>['seguimiento','memo_firma_pendiente',self::C,true,false],
        'registrar_firma_memo'=>['memo_firma_pendiente','memo_envio_pendiente',self::C,true,false],
        'registrar_envio_memo'=>['memo_envio_pendiente','seguimiento',self::C,true,true],
        'cerrar'=>['respuesta_registrada','cerrado',self::C,false,false],
    ];
    public static function catalogo(Requerimiento $r): array {
        return match($r->tipo) {
            'oficio','ventanilla_unica','seo' => self::JURIDICA,
            'circular_siad' => self::SIAD,
            'preinforme','informe_final','oficio_conocimiento' => self::CONTROL,
            default => [],
        };
    }
    public static function acciones(Requerimiento $r, User $u): array {
        if(!$u->activo || $r->estado==='finalizado' || in_array($r->etapa_flujo,['cerrado','despacho_pendiente'],true)) return [];
        if(!in_array($u->rol,['administrador', $r->area==='juridica'?'direccion_juridica':'direccion_control'],true)) return [];
        $out=[];
        foreach(self::catalogo($r) as $accion=>$def){
            if(in_array($accion,['derivar','cerrar','registrar_envio'],true)) continue; // El nuevo módulo registra destinatarios reales.
            if($accion==='recibir_antecedentes' && $u->rol==='unidad' && $r->derivaciones()->exists()) continue;
            if(in_array($accion,['recibir_antecedentes','registrar_respuesta','cerrar'],true) && $r->derivaciones()->whereNotIn('estado',['aceptada','anulada'])->exists()) continue;
            if($def[0]===$r->etapa_flujo && in_array($u->rol,$def[2],true)) $out[$accion]=$def;
        }
        return $out;
    }
    public static function ejecutar(Requerimiento $r, User $u, string $accion, array $datos): void {
        DB::transaction(function() use($r,$u,$accion,$datos) {
            $r=Requerimiento::whereKey($r->id)->lockForUpdate()->firstOrFail();
            $validas=self::acciones($r,$u);
            if(!isset($validas[$accion])) throw ValidationException::withMessages(['accion'=>'La acción no está permitida en esta etapa o para su perfil.']);
            [$origen,$destino,$roles,$documento,$externo]=$validas[$accion];
            if($documento){
                $id=$datos['documento_cgr_id']??null;
                if(!$id || !$r->documentos()->whereKey($id)->where(fn($q)=>$q->whereNull('respuesta_derivacion_id')->orWhereHas('respuestaDerivacion',fn($a)=>$a->where('estado','aceptada')->whereHas('derivacion',fn($d)=>$d->where('estado','aceptada'))))->exists()) throw ValidationException::withMessages(['documento_cgr_id'=>'Seleccione un documento previamente adjuntado a este requerimiento.']);
            }
            if($externo && (empty($datos['referencia_externa']) || empty($datos['fecha_actuacion']))) throw ValidationException::withMessages(['referencia_externa'=>'Debe indicar folio y fecha del comprobante de envío externo.']);
            if($accion==='derivar' && (!$r->responsable_id || !$r->fecha_limite_interna)) throw ValidationException::withMessages(['accion'=>'Antes de derivar, asigne responsable y plazo interno.']);
            $estado=match($destino){
                'recepcion'=>'recibido','analisis','plazo_definido'=>'analisis',
                'esperando_antecedentes'=>'derivado','redaccion'=>'en_respuesta',
                'revision'=>'revision','firma_pendiente','memo_firma_pendiente'=>'firma',
                'envio_pendiente','memo_envio_pendiente'=>'firma',
                'seguimiento','incorporado','reporte_emitido'=>'seguimiento',
                'respuesta_registrada'=>'respondido','cerrado'=>'finalizado',default=>'seguimiento'
            };
            $actualizacion=['etapa_flujo'=>$destino,'estado'=>$estado];
            if($accion==='registrar_envio'){
                $actualizacion['referencia_envio_externo']=$datos['referencia_externa'];
                $actualizacion['enviado_externamente_el']=$datos['fecha_actuacion'];
                $actualizacion['fecha_respuesta']=$datos['fecha_actuacion'];
            }
            $r->update($actualizacion);
            $r->movimientosFlujo()->create([
                'usuario_id'=>$u->id,'accion'=>$accion,'etapa_origen'=>$origen,'etapa_destino'=>$destino,
                'observacion'=>$datos['observacion'],'documento_cgr_id'=>$datos['documento_cgr_id']??null,
                'referencia_externa'=>$datos['referencia_externa']??null,'fecha_actuacion'=>$externo?$datos['fecha_actuacion']:now('America/Santiago')->toDateString(),
            ]);
            $r->actuaciones()->create([
                'usuario_id'=>$u->id,'accion'=>'flujo','estado_anterior'=>$origen,'estado_nuevo'=>$destino,
                'observaciones'=>$accion.': '.$datos['observacion'],
            ]);
        });
    }
}
