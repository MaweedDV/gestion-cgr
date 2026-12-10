@extends('layouts.cgr')
@section('cabecera_titulo','Gestión de prórrogas')
@section('cabecera_subtitulo','Solicitudes internas y resoluciones oficiales CGR')
@section('contenido')
<div class="panel p-3">
<form method="get" class="mb-3"><label class="form-label">Estado</label><select name="estado" class="form-select mb-2"><option value="">Todas</option>@foreach(['solicitada','aprobada','rechazada'] as $estado)<option value="{{ $estado }}" @selected(request('estado')===$estado)>{{ ucfirst($estado) }}</option>@endforeach</select><button class="btn btn-primary">Filtrar</button></form>
@forelse($items as $p)
 <div class="mb-3"><strong>{{ $p->requerimiento->folio }}</strong>
 @if($p->derivacion_id)<a href="{{ route('derivaciones.show',$p->derivacion) }}">{{ $p->derivacion->unidad->nombre }}</a>@else<a href="{{ route('requerimientos.show',$p->requerimiento) }}">Expediente</a>@endif
 @include('prorrogas.ficha',['p'=>$p])</div>
@empty<p>No hay solicitudes registradas.</p>@endforelse
{{ $items->links() }}
</div>
@endsection
