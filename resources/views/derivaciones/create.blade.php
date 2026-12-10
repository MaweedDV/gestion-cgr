@extends('layouts.cgr')
@section('cabecera_titulo','Nueva derivación múltiple')
@section('contenido')
<div class="panel p-4">
<h2 class="section-title">{{ $requerimiento->folio }} — {{ $requerimiento->asunto }}</h2>
<p>Plazo CGR: {{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'Sin definir' }} · Plazo interno: {{ $requerimiento->fecha_limite_interna?->format('d/m/Y') ?? 'Sin definir' }}</p>
<p>Seleccione una o más unidades. Cada unidad recibe instrucciones y un plazo independiente. Solo se muestran unidades activas con funcionarios habilitados.</p>
<form method="POST" action="{{route('derivaciones.store',$requerimiento)}}">@csrf
@foreach($unidades as $i=>$unidad)
<div class="border rounded p-3 mb-2">
<label class="form-check-label fw-bold"><input class="form-check-input destino" type="checkbox" name="destinos[{{$i}}][unidad_id]" value="{{$unidad->id}}" @checked(old("destinos.$i.unidad_id"))> {{ $unidad->nombre }} ({{ $unidad->sigla }})</label>
<div class="campos mt-2">
<label class="form-label">Fecha límite de respuesta</label><input class="form-control mb-2" type="date" name="destinos[{{$i}}][fecha_limite]" value="{{old("destinos.$i.fecha_limite")}}" min="{{now('America/Santiago')->toDateString()}}" max="{{$requerimiento->fecha_limite_interna?->toDateString()}}" disabled required>
<label class="form-label">Antecedentes solicitados</label><textarea class="form-control" name="destinos[{{$i}}][instrucciones]" disabled required maxlength="4000">{{old("destinos.$i.instrucciones")}}</textarea>
</div></div>
@endforeach
@if($unidades->isEmpty())<p>No existen unidades disponibles. Revise el catálogo y las asignaciones de funcionarios.</p>@endif
<button class="btn btn-primary" @disabled($unidades->isEmpty() || !$requerimiento->fecha_limite_interna)>Enviar derivaciones</button>
<a class="btn btn-outline-secondary" href="{{route('requerimientos.show',$requerimiento)}}">Volver</a>
</form></div>
<script>document.querySelectorAll('.destino').forEach(c=>{const actualizar=()=>c.closest('.border').querySelectorAll('.campos input,.campos textarea').forEach(e=>e.disabled=!c.checked);c.addEventListener('change',actualizar);actualizar();});</script>
@endsection
