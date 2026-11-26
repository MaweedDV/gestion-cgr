@extends('layouts.cgr')
@section('titulo',$requerimiento->folio)
@section('cabecera_titulo','Detalle del requerimiento')
@section('cabecera_subtitulo','Seguimiento completo del expediente, actuaciones, documentos y control de flujo')
@section('contenido')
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
</div>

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

        @if(in_array(auth()->user()->rol,['administrador','direccion_control','direccion_juridica']))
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

        @if($requerimiento->estado !== 'finalizado')
            <div class="panel p-3 mb-4">
                <div class="section-title">Adjuntar documento</div>
                <p class="section-subtitle mb-3">Suba respaldos, respuestas, oficios u otros anexos</p>
                <form method="post" enctype="multipart/form-data" action="{{ route('requerimientos.documentos',$requerimiento) }}">
                    @csrf
                    <input class="form-control mb-3" type="file" name="archivo" required accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                    <button class="btn btn-outline-primary">Guardar documento</button>
                </form>
            </div>

            <div class="panel p-3 mb-4">
                <div class="section-title">Solicitar prórroga</div>
                <p class="section-subtitle mb-3">Registre una ampliación de plazo para revisión interna</p>
                <form method="post" action="{{ route('requerimientos.prorrogas',$requerimiento) }}">
                    @csrf
                    <label class="form-label">Nueva fecha solicitada</label>
                    <input class="form-control mb-2" type="date" name="nueva_fecha_solicitada" required>
                    <label class="form-label">Fundamento</label>
                    <textarea class="form-control mb-3" name="motivo" required></textarea>
                    <button class="btn btn-outline-primary">Registrar solicitud</button>
                </form>
            </div>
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
            @forelse($requerimiento->prorrogas as $p)
                <div class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-3 flex-wrap">
                        <strong>{{ ucfirst($p->estado) }}</strong>
                        <span>Solicitada: {{ $p->nueva_fecha_solicitada->format('d/m/Y') }}</span>
                    </div>
                    <p class="mb-2 mt-2">{{ $p->motivo }}</p>
                    @if($p->estado==='solicitada' && in_array(auth()->user()->rol,['administrador','direccion_control','direccion_juridica']))
                        <form method="post" action="{{ route('prorrogas.resolver',$p) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label">Resolución</label>
                                <select name="estado" class="form-select" required>
                                    <option value="aprobada">Aprobar</option>
                                    <option value="rechazada">Rechazar</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nueva fecha aprobada</label>
                                <input type="date" name="nueva_fecha_aprobada" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Observaciones</label>
                                <input name="observaciones" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-outline-primary btn-sm">Resolver solicitud</button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <div class="empty-state">No hay solicitudes de prórroga registradas.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
