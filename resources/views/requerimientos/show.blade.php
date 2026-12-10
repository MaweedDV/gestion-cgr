@extends('layouts.cgr')
@section('titulo',$requerimiento->folio)
@section('cabecera_titulo','Detalle del requerimiento')
@section('cabecera_subtitulo','Seguimiento completo del expediente, actuaciones, documentos y control de flujo')
@section('contenido')
@include('despachos.form')
<div class="mb-3">
    <a href="{{ route('requerimientos.index') }}" class="btn btn-outline-secondary btn-sm">← Volver al listado</a>
</div>

<div class="panel p-4 mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
        <div>
            <div class="section-title">{{ $requerimiento->folio }}</div>
            <p class="section-subtitle mb-2">{{ $requerimiento->asunto }}</p>
            <span class="status-pill status-{{ $requerimiento->estado }}">{{ str_replace('_',' ',$requerimiento->estado) }}</span>
        </div>
        <div class="text-lg-end">
            <div class="small text-muted">Etapa actual del flujo</div>
            <div class="fw-bold">{{ ucwords(str_replace('_',' ',$requerimiento->etapa_flujo)) }}</div>
        </div>
    </div>

    <p class="text-muted mb-4">{{ $requerimiento->descripcion ?: 'Sin descripción adicional.' }}</p>

    <div class="info-list">
        <div class="info-item"><strong>Área</strong>{{ ucfirst($requerimiento->area) }}</div>
        <div class="info-item"><strong>Tipo</strong>{{ str_replace('_',' ',$requerimiento->tipo) }}</div>
        <div class="info-item"><strong>Número de oficio</strong>{{ $requerimiento->numero_oficio ?? '—' }}</div>
        <div class="info-item"><strong>Plazo CGR</strong>{{ $requerimiento->fecha_limite?->format('d/m/Y') ?? '—' }}</div>
        <div class="info-item"><strong>Plazo interno</strong>{{ $requerimiento->fecha_limite_interna?->format('d/m/Y') ?? '—' }}</div>
        <div class="info-item"><strong>Responsable</strong>{{ $requerimiento->responsable?->name ?? 'Pendiente de asignación' }}</div>
    </div>
    @if($requerimiento->estado!=='finalizado')
    <div class="mt-3 d-flex flex-wrap gap-3">
    @foreach(['Plazo CGR'=>$requerimiento->fecha_limite,'Plazo interno'=>$requerimiento->fecha_limite_interna] as $nombre=>$fecha)
      @if($fecha)
      @php
          $dias = (int) now('America/Santiago')->startOfDay()->diffInDays(
              \Carbon\Carbon::parse($fecha->toDateString(), 'America/Santiago'),
              false
          );
      @endphp
      <span class="{{ $dias<0?'text-danger':($dias<=3?'text-warning':'') }}"><strong>{{$nombre}}:</strong> {{$dias<0?'Vencido hace '.abs($dias):'Restan '.$dias}} días corridos</span>
      @endif
    @endforeach
    </div>
    @endif
</div>

@if(in_array(auth()->user()->rol,['administrador',\App\Http\Controllers\DerivacionController::rolResponsable($requerimiento)],true))
<div class="panel p-3 mb-4">
 <div class="d-flex justify-content-between flex-wrap gap-2"><h2 class="section-title">Derivaciones internas</h2>
 @if(\App\Http\Controllers\DerivacionController::puedeDerivar($requerimiento,auth()->user()))<a class="btn btn-primary" href="{{route('derivaciones.create',$requerimiento)}}">Nueva derivación múltiple</a>@endif</div>
 @php
 $derivaciones=$requerimiento->derivaciones()->with('unidad')->get();
 $vigentes=$derivaciones->where('estado','!=','anulada');
 $aceptadas=$vigentes->where('estado','aceptada')->count();
 @endphp
 <p>Respuestas aceptadas: {{$aceptadas}} de {{$vigentes->count()}} derivaciones vigentes · Anuladas: {{$derivaciones->where('estado','anulada')->count()}}</p>
 @if($vigentes->count())<div class="progress mb-3"><div class="progress-bar" style="width: {{round(100*$aceptadas/$vigentes->count())}}%">{{round(100*$aceptadas/$vigentes->count())}}%</div></div>@endif
 @if(auth()->user()->rol===\App\Http\Controllers\DerivacionController::rolResponsable($requerimiento) && $requerimiento->estado!=='finalizado' && $vigentes->contains(fn($d)=>$d->pendienteUnidad()))
 <form method="POST" action="{{route('derivaciones.recordar',$requerimiento)}}" class="mb-3">@csrf <button class="btn btn-outline-primary">Enviar recordatorio a unidades pendientes</button></form>
 @endif
 @forelse($derivaciones as $d)
 <div class="border-bottom py-2"><strong>{{ $d->unidad->nombre }}</strong> · {{ $d->estado }} · Plazo: {{ $d->fecha_limite->format('d/m/Y') }} @if($d->pendienteUnidad() && $requerimiento->estado!=='finalizado') · {{ $d->diasRestantes() }} días corridos restantes @endif · <a href="{{route('derivaciones.show',$d)}}">Ver respuestas</a></div>
 @empty <p class="text-muted">No existen derivaciones individuales registradas.</p> @endforelse
 <a href="{{route('derivaciones.index')}}">Consultar bandeja de derivaciones</a>
</div>
@endif
<div class="row g-4">
    <div class="col-xl-5">
        <div class="panel p-3 mb-4">
            <div class="section-title">Flujo del procedimiento</div>
            <p class="section-subtitle mb-3">Acciones permitidas según perfil y etapa actual</p>
            @if(count($accionesFlujo))
                <form method="post" action="{{ route('requerimientos.flujo',$requerimiento) }}">
                    @csrf
                    <label class="form-label">Acción</label>
                    <select class="form-select mb-2" name="accion" required>
                        <option value="">Seleccione una acción</option>
                        @foreach($accionesFlujo as $accion => $def)
                            <option value="{{ $accion }}" @selected(old('accion')===$accion)>{{ ucwords(str_replace('_',' ',$accion)) }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Observaciones / fundamento</label>
                    <textarea class="form-control mb-2" name="observacion" required>{{ old('observacion') }}</textarea>
                    <label class="form-label">Documento de respaldo</label>
                    <select class="form-select mb-2" name="documento_cgr_id">
                        <option value="">Sin documento</option>
                        @foreach($requerimiento->documentos as $d)
                            <option value="{{ $d->id }}">{{ $d->nombre_original }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Folio o referencia externa</label>
                    <input class="form-control mb-2" name="referencia_externa" value="{{ old('referencia_externa') }}">
                    <label class="form-label">Fecha del comprobante</label>
                    <input class="form-control mb-3" type="date" name="fecha_actuacion" value="{{ old('fecha_actuacion') }}">
                    <button class="btn btn-primary">Registrar actuación</button>
                </form>
                <p class="small text-muted mt-3 mb-0">Las firmas y envíos se registran con respaldo; no se ejecutan electrónicamente desde esta plataforma.</p>
            @else
                <div class="empty-state">No hay acciones disponibles para su perfil en esta etapa.</div>
            @endif
        </div>

        @if(in_array(auth()->user()->rol,['administrador',\App\Http\Controllers\DerivacionController::rolResponsable($requerimiento)],true) && !in_array($requerimiento->etapa_flujo,['cerrado','despacho_pendiente'],true))
            <div class="panel p-3 mb-4">
                <div class="section-title">Asignar responsable</div>
                <p class="section-subtitle mb-3">Defina funcionario y unidad municipal a cargo</p>
                <form method="post" action="{{ route('requerimientos.asignar',$requerimiento) }}">
                    @csrf
                    <select class="form-select mb-2" name="responsable_id" required>
                        @foreach($usuarios as $u)
                            <option value="{{ $u->id }}" @selected($requerimiento->responsable_id===$u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <input class="form-control mb-2" name="unidad_responsable" required value="{{ $requerimiento->unidad_responsable }}" placeholder="Unidad municipal">
                    <button class="btn btn-outline-primary">Actualizar asignación</button>
                </form>
            </div>
        @endif

        @if($requerimiento->estado !== 'finalizado' && $requerimiento->etapa_flujo !== 'despacho_pendiente' && in_array(auth()->user()->rol,['administrador','oficina_partes',\App\Http\Controllers\DerivacionController::rolResponsable($requerimiento)],true))
            <div class="panel p-3 mb-4">
                <div class="section-title">Adjuntar documento</div>
                <p class="section-subtitle mb-3">Suba respaldos, respuestas, oficios u otros anexos</p>
                <form method="post" enctype="multipart/form-data" action="{{ route('requerimientos.documentos',$requerimiento) }}">
                    @csrf
                    <input class="form-control mb-3" type="file" name="archivo" required accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                    <button class="btn btn-outline-primary">Guardar documento</button>
                </form>
            </div>

            @if(\App\Http\Controllers\ProrrogaController::direccion($requerimiento,auth()->user()) && \App\Http\Controllers\ProrrogaController::abierta($requerimiento) && $requerimiento->fecha_limite)
            <div class="panel p-3 mb-4">
                <div class="section-title">Solicitar prórroga oficial CGR</div>
                <p class="section-subtitle">El plazo oficial se mantiene hasta registrar la resolución de Contraloría. El despacho se realiza por el canal institucional vigente.</p>
                @include('prorrogas.solicitar',['rutaSolicitud'=>route('requerimientos.prorrogas',$requerimiento)])
            </div>
            @endif
        @endif

        <div class="panel p-3">
            <div class="section-title">Documentos adjuntos</div>
            <p class="section-subtitle mb-3">Archivos disponibles para consulta y descarga</p>
            @forelse($requerimiento->documentos as $d)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-3">
                    <div>
                        <div class="fw-semibold">{{ $d->nombre_original }}</div>
                        <small class="text-muted">{{ $d->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <a href="{{ route('documentos.descargar',$d) }}" class="btn btn-sm btn-outline-primary">Descargar</a>
                </div>
            @empty
                <div class="empty-state">No existen documentos adjuntos.</div>
            @endforelse
        </div>
    </div>

    <div class="col-xl-7">
        <div class="panel p-3 mb-4">
            <div class="section-title">Historial de actuaciones</div>
            <p class="section-subtitle mb-3">Trazabilidad completa del flujo y la bitácora general del expediente</p>

            <h6 class="text-muted">Flujo de trabajo</h6>
            @forelse($requerimiento->movimientosFlujo as $m)
                <div class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-3 flex-wrap">
                        <strong>{{ ucwords(str_replace('_',' ',$m->accion)) }}</strong>
                        <small class="text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <div class="small text-muted mb-1">{{ $m->usuario?->name }} | {{ $m->etapa_origen }} → {{ $m->etapa_destino }}</div>
                    <div>{{ $m->observacion }}</div>
                    @if($m->referencia_externa)
                        <div class="small mt-1"><strong>Referencia:</strong> {{ $m->referencia_externa }}</div>
                    @endif
                </div>
            @empty
                <div class="empty-state">Sin movimientos registrados en el nuevo flujo.</div>
            @endforelse

            <h6 class="text-muted mt-4">Bitácora general</h6>
            @forelse($requerimiento->actuaciones as $a)
                <div class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-3 flex-wrap">
                        <strong>{{ $a->accion }}</strong>
                        <small class="text-muted">{{ $a->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <div class="small text-muted">{{ $a->usuario?->name }} — {{ $a->estado_anterior }} → {{ $a->estado_nuevo }}</div>
                    <div>{{ $a->observaciones }}</div>
                </div>
            @empty
                <div class="empty-state">Sin actuaciones registradas.</div>
            @endforelse
        </div>

        <div class="panel p-3">
            <div class="section-title">Prórrogas</div>
            <p class="section-subtitle mb-3">Solicitudes de ampliación de plazo y su resolución</p>
            @forelse($requerimiento->prorrogas->filter(fn($p)=>\App\Http\Controllers\ProrrogaController::puedeVer($p,auth()->user())) as $p)
                @include('prorrogas.ficha',['p'=>$p])
            @empty
                <div class="empty-state">No hay solicitudes de prórroga disponibles.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
