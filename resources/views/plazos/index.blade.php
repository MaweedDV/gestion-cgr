@extends('layouts.cgr')
@section('titulo','Control de plazos')
@section('cabecera_titulo','Control de plazos')
@section('cabecera_subtitulo','Bandeja de requerimientos pendientes y fechas de respuesta')
@section('contenido')
<div class="row g-3 mb-4">
@foreach(['vencidos'=>'Vencidos','hoy'=>'Vencen hoy','proximos'=>'Próximos 7 días'] as $clave=>$etiqueta)
<div class="col-md-4"><a class="text-decoration-none text-dark" href="{{route('plazos.index',['situacion'=>$clave])}}"><div class="panel p-4"><div class="subtitulo">{{$etiqueta}}</div><div class="fs-2 fw-bold">{{$conteos[$clave]}}</div></div></a></div>
@endforeach
</div>
<div class="panel p-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="section-title mb-0">Requerimientos por atender</h2><form method="get" class="d-flex gap-2"><select name="situacion" class="form-select" aria-label="Situación del plazo"><option value="todos" @selected($situacion==='todos')>Todos los pendientes con plazo</option><option value="vencidos" @selected($situacion==='vencidos')>Vencidos</option><option value="hoy" @selected($situacion==='hoy')>Vencen hoy</option><option value="proximos" @selected($situacion==='proximos')>Próximos 7 días</option></select><button class="btn btn-primary">Filtrar</button></form></div>
<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Folio</th><th>Asunto</th><th>Área</th><th>Plazo CGR</th><th>Responsable</th><th>Acción</th></tr></thead><tbody>@forelse($items as $r)<tr><td>{{$r->folio}}</td><td>{{$r->asunto}}</td><td>{{ucfirst($r->area)}}</td><td>{{$r->fecha_limite?->format('d/m/Y')}} @if($r->fecha_limite?->isPast())<span class="status-pill status-vencido">Vencido</span>@endif</td><td>{{$r->responsable?->name ?? 'Sin asignar'}}</td><td><a class="btn btn-sm btn-outline-primary" href="{{route('requerimientos.show',$r)}}">Gestionar</a></td></tr>@empty<tr><td colspan="6" class="empty-state">No hay registros para este filtro.</td></tr>@endforelse</tbody></table></div>{{$items->links()}}</div>
@endsection
