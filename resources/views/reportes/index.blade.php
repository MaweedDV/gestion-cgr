@extends('layouts.cgr')
@section('titulo','Reportes')
@section('cabecera_titulo','Reportes institucionales')
@section('cabecera_subtitulo','Consulta y exportación de requerimientos autorizados')
@section('contenido')
<div class="panel p-4 mb-4"><div class="section-title mb-3">Filtros del reporte</div><form method="get" class="row g-3 align-items-end">
<div class="col-md-3"><label class="form-label">Área</label><select name="area" class="form-select"><option value="">Todas</option>@foreach(['control'=>'Dirección de Control','juridica'=>'Dirección Jurídica','siad'=>'SIAD'] as $v=>$n)<option value="{{$v}}" @selected(request('area')===$v)>{{$n}}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Estado</label><select name="estado" class="form-select"><option value="">Todos</option>@foreach(['recibido','analisis','derivado','en_respuesta','revision','complemento','firma','respondido','seguimiento','finalizado'] as $e)<option value="{{$e}}" @selected(request('estado')===$e)>{{ucwords(str_replace('_',' ',$e))}}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label">Recibido desde</label><input name="desde" type="date" value="{{request('desde')}}" class="form-control"></div>
<div class="col-md-2"><label class="form-label">Recibido hasta</label><input name="hasta" type="date" value="{{request('hasta')}}" class="form-control"></div>
<div class="col-md-2 d-grid"><button class="btn btn-primary">Consultar</button></div>
</form><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4"><span><strong>{{$total}}</strong> expedientes coinciden con los filtros.</span><a class="btn btn-outline-primary" href="{{route('reportes.csv',request()->only(['area','estado','desde','hasta']))}}">Descargar CSV para Excel</a></div></div>
<div class="panel p-4"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Folio</th><th>Asunto</th><th>Área</th><th>Estado</th><th>Plazo</th><th>Responsable</th></tr></thead><tbody>@forelse($items as $r)<tr><td>{{$r->folio}}</td><td>{{$r->asunto}}</td><td>{{$r->area}}</td><td><span class="status-pill status-{{$r->estado}}">{{str_replace('_',' ',$r->estado)}}</span></td><td>{{$r->fecha_limite?->format('d/m/Y') ?? '—'}}</td><td>{{$r->responsable?->name ?? 'Sin asignar'}}</td></tr>@empty<tr><td colspan="6" class="empty-state">Sin resultados</td></tr>@endforelse</tbody></table></div>{{$items->links()}}</div>
@endsection
