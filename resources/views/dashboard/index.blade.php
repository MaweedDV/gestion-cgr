@extends('layouts.cgr')
@section('titulo','Panel principal')
@section('cabecera_titulo','Panel principal')
@section('cabecera_subtitulo','Resumen general de requerimientos de Contraloría, plazos y seguimiento institucional')
@section('contenido')
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3"><div class="card-soft metric"><div class="label">Total requerimientos</div><div class="value">{{ $stats['total'] }}</div><div class="hint">Expedientes registrados en el sistema</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="card-soft metric"><div class="label">Pendientes</div><div class="value">{{ $stats['pendientes'] }}</div><div class="hint">Aún requieren gestión o respuesta</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="card-soft metric"><div class="label">Vencidos</div><div class="value">{{ $stats['vencidos'] }}</div><div class="hint">Plazo superado sin cierre</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="card-soft metric"><div class="label">Finalizados</div><div class="value">{{ $stats['finalizados'] }}</div><div class="hint">Casos cerrados y trazados</div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="panel p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="section-title">Distribución por área</div>
                    <p class="section-subtitle">Cantidad de requerimientos por unidad responsable</p>
                </div>
                <a href="{{ route('requerimientos.index') }}" class="btn btn-outline-primary btn-sm">Ver listado</a>
            </div>
            <div class="row g-3">
                @foreach(['control'=>'Dirección de Control','juridica'=>'Dirección Jurídica','siad'=>'SIAD'] as $clave => $nombre)
                    <div class="col-md-4">
                        <div class="info-item h-100">
                            <strong>{{ $nombre }}</strong>
                            <div class="fs-3 fw-bold">{{ $porArea[$clave] ?? 0 }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel p-4 h-100">
            <div class="section-title">Estados de tramitación</div>
            <p class="section-subtitle mb-3">Vista rápida del avance de los expedientes</p>
            <div class="row g-2">
                @forelse($porEstado as $estado => $total)
                    <div class="col-md-6">
                        <div class="info-item d-flex justify-content-between align-items-center">
                            <span class="status-pill status-{{ $estado }}">{{ str_replace('_',' ',$estado) }}</span>
                            <span class="fw-bold">{{ $total }}</span>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">No hay datos para mostrar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="panel p-4 h-100">
            <div class="section-title">Próximos a vencer</div>
            <p class="section-subtitle mb-3">Requerimientos que necesitan atención prioritaria</p>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Folio</th><th>Asunto</th><th>Plazo</th><th></th></tr></thead>
                    <tbody>
                    @forelse($proximosVencer as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->folio }}</td>
                            <td>{{ $item->asunto }}</td>
                            <td>
                                {{ $item->fecha_limite?->format('d/m/Y') }}
                                @if($item->fecha_limite && $item->fecha_limite->isPast())
                                    <span class="status-pill status-vencido ms-1">Vencido</span>
                                @endif
                            </td>
                            <td><a href="{{ route('requerimientos.show',$item) }}" class="btn btn-sm btn-outline-primary">Abrir</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">No hay requerimientos próximos a vencer.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel p-4 h-100">
            <div class="section-title">Ingresos recientes</div>
            <p class="section-subtitle mb-3">Últimos requerimientos registrados en la plataforma</p>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Folio</th><th>Área</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse($recientes as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->folio }}</td>
                            <td>{{ ucfirst($item->area) }}</td>
                            <td><span class="status-pill status-{{ $item->estado }}">{{ str_replace('_',' ',$item->estado) }}</span></td>
                            <td><a href="{{ route('requerimientos.show',$item) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Todavía no hay requerimientos ingresados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
