@extends('layouts.cgr')
@section('titulo','Mis avisos')
@section('cabecera_titulo','Avisos y recordatorios')
@section('cabecera_subtitulo','Asignaciones y alertas de plazos de los expedientes a su cargo')
@section('contenido')
<div class="panel p-4">
 <div class="d-flex justify-content-between flex-wrap gap-2 align-items-center mb-3">
  <div><h2 class="section-title">Mis avisos</h2><p class="section-subtitle">Seleccione un aviso para consultar el requerimiento.</p></div>
  <form method="GET" class="d-flex gap-2"><label for="estado" class="visually-hidden">Estado</label>
   <select id="estado" name="estado" class="form-select"><option value="pendientes" @selected($estado==='pendientes')>Sin leer</option><option value="leidos" @selected($estado==='leidos')>Leídos</option><option value="todos" @selected($estado==='todos')>Todos</option></select>
   <button class="btn btn-primary">Filtrar</button></form>
 </div>
 @forelse($avisos as $aviso)
 <div class="border-bottom py-3 d-flex justify-content-between gap-3 flex-wrap">
  <div class="flex-grow-1"><div class="fw-semibold">{{ $aviso->titulo }} @if(!$aviso->leido_el)<span class="badge bg-primary">Nuevo</span>@endif</div>
   <p class="mb-1">{{ $aviso->mensaje }}</p><div class="small text-muted">{{ $aviso->created_at->format('d/m/Y H:i') }}</div>
   @if($aviso->derivacion_id)<a href="{{ route('derivaciones.show',$aviso->derivacion_id) }}">Abrir derivación</a>
   @elseif($aviso->requerimiento)<a href="{{route('requerimientos.show',$aviso->requerimiento)}}">Abrir expediente {{ $aviso->requerimiento->folio }}</a>@endif
  </div>
  @if(!$aviso->leido_el)<form method="POST" action="{{route('avisos.leido',$aviso)}}">@csrf @method('PATCH')<button class="btn btn-outline-primary btn-sm">Marcar leído</button></form>@endif
 </div>
 @empty <p class="empty-state">No hay avisos en esta categoría.</p> @endforelse
 {{ $avisos->links() }}
</div>
@endsection
