@extends('layouts.cgr')
@section('titulo','Requerimientos')
@section('cabecera_titulo','Requerimientos de Contraloría')
@section('cabecera_subtitulo','Listado centralizado para consultar, filtrar y hacer seguimiento de requerimientos municipales')
@section('contenido')
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
    <div>
        <div class="section-title">Bandeja de requerimientos</div>
        <p class="section-subtitle">Controle respuestas, plazos, responsables y estado de tramitación</p>
    </div>
    @if(in_array(auth()->user()->rol,['administrador','direccion_control','direccion_juridica']))
        <a class="btn btn-primary" href="{{ route('requerimientos.create') }}">+ Nuevo requerimiento</a>
    @endif
</div>

<form method="get" class="panel p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Buscar</label>
            <input class="form-control" name="buscar" value="{{ request('buscar') }}" placeholder="Folio, número de oficio o asunto">
        </div>
        <div class="col-md-3">
            <label class="form-label">Área</label>
            <select name="area" class="form-select">
                <option value="">Todas las áreas</option>
                @foreach(['control'=>'Dirección de Control','juridica'=>'Dirección Jurídica','siad'=>'SIAD'] as $v=>$l)
                    <option value="{{ $v }}" @selected(request('area')===$v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach(['recibido','analisis','derivado','en_respuesta','revision','complemento','firma','respondido','seguimiento','finalizado'] as $estado)
                    <option value="{{ $estado }}" @selected(request('estado')===$estado)>{{ ucwords(str_replace('_',' ',$estado)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-primary">Filtrar</button>
        </div>
    </div>
</form>

<div class="panel p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Asunto</th>
                    <th>Área</th>
                    <th>Responsable</th>
                    <th>Plazo CGR</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="fw-semibold">{{ $item->folio }}</td>
                    <td>
                        <div class="fw-semibold">{{ $item->asunto }}</div>
                        @if($item->numero_oficio)
                            <small class="text-muted">Oficio: {{ $item->numero_oficio }}</small>
                        @endif
                    </td>
                    <td>{{ ucfirst($item->area) }}</td>
                    <td>{{ $item->responsable?->name ?? 'Sin asignar' }}</td>
                    <td>
                        @if($item->fecha_limite)
                            {{ $item->fecha_limite->format('d/m/Y') }}
                            @if($item->fecha_limite->isPast() && !in_array($item->estado,['respondido','finalizado']))
                                <div class="mt-1"><span class="status-pill status-vencido">Vencido</span></div>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td><span class="status-pill status-{{ $item->estado }}">{{ str_replace('_',' ',$item->estado) }}</span></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('requerimientos.show',$item) }}">Ver detalle</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">No existen requerimientos para los filtros seleccionados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
</div>
@endsection
