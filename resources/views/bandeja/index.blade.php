@extends('layouts.cgr')
@section('titulo','Bandeja de trabajo')
@section('cabecera_titulo','Bandeja de trabajo')
@section('cabecera_subtitulo','Expedientes por área y responsable, ordenados por fecha de vencimiento')
@section('contenido')
<form method="GET" class="panel p-3 mb-3"><div class="row g-2 align-items-end">
 <div class="col-md-4"><label class="form-label">Área</label><select class="form-select" name="area"><option value="">Todas mis áreas visibles</option>
 @foreach(['control'=>'Dirección de Control','juridica'=>'Dirección Jurídica','siad'=>'SIAD'] as $v=>$l)<option value="{{$v}}" @selected($area===$v)>{{$l}}</option>@endforeach</select></div>
 <div class="col-md-4"><label class="form-label">Mostrar</label><select name="vista" class="form-select"><option value="pendientes" @selected($vista==='pendientes')>Pendientes</option><option value="mios" @selected($vista==='mios')>Asignados a mí</option><option value="todos" @selected($vista==='todos')>Todos los visibles</option></select></div>
 <div class="col-md-4"><button class="btn btn-primary">Aplicar filtros</button></div></div></form>
<div class="panel p-3"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Folio</th><th>Asunto</th><th>Área</th><th>Responsable</th><th>Plazo CGR</th><th>Estado</th><th></th></tr></thead><tbody>
@forelse($items as $item)<tr><td class="fw-semibold">{{$item->folio}}</td><td>{{$item->asunto}}</td><td>{{['control'=>'Control','juridica'=>'Jurídica','siad'=>'SIAD'][$item->area]??$item->area}}</td><td>{{$item->responsable?->name??'Sin asignar'}}</td><td>{{$item->fecha_limite?->format('d/m/Y')??'—'}} @if($item->fecha_limite && $item->fecha_limite->isPast() && !in_array($item->estado,['respondido','finalizado']))<span class="status-pill status-vencido">Vencido</span>@endif</td><td><span class="status-pill status-{{$item->estado}}">{{str_replace('_',' ',$item->estado)}}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{route('requerimientos.show',$item)}}">Ver</a></td></tr>
@empty<tr><td colspan="7" class="empty-state">No se encontraron expedientes con estos filtros.</td></tr>@endforelse
</tbody></table></div>{{ $items->links() }}</div>
@endsection
