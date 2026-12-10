@extends('layouts.cgr')
@section('titulo','Despachos oficiales')
@section('cabecera_titulo','Secretaría Municipal / Oficina de Partes')
@section('contenido')
<div class="panel p-3"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Folio</th><th>Área</th><th>Asunto</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
@forelse($items as $r)
<tr><td>{{ $r->folio }}</td><td>{{ $r->area }}</td><td>{{ $r->asunto }}</td><td>{{ $r->etapa_flujo==='cerrado'?'Finalizado':'Pendiente de despacho' }}</td><td><a class="btn btn-outline-primary btn-sm" href="{{route('requerimientos.show',$r)}}">Ver expediente</a></td></tr>
@empty
<tr><td colspan="5">No hay despachos registrados.</td></tr>
@endforelse
</tbody></table></div>{{ $items->links() }}</div>
@endsection
