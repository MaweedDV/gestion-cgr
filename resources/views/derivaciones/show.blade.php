@extends('layouts.cgr')
@section('cabecera_titulo','Detalle de derivación')
@section('cabecera_subtitulo','Seguimiento, respuestas y documentos de la unidad destinataria')
@section('contenido')
<a href="{{route('derivaciones.index')}}" class="btn btn-outline-secondary mb-3">Volver a derivaciones</a>
<div class="panel p-4 mb-3">
<h2 class="section-title">{{ $d->requerimiento->folio }} — {{ $d->unidad->nombre }}</h2>
<p>Dirección de origen: {{ $d->direccion_origen==='direccion_juridica'?'Dirección Jurídica':'Dirección de Control' }}</p>
<p>Estado: <strong>{{ ucfirst($d->estado) }}</strong></p>
<p>Plazo CGR: {{ $d->requerimiento->fecha_limite?->format('d/m/Y') ?? 'Sin definir' }} · Plazo interno: {{ $d->requerimiento->fecha_limite_interna?->format('d/m/Y') ?? 'Sin definir' }}</p>
<p>Plazo individual: {{ $d->fecha_limite->format('d/m/Y') }} @if($abierta && $d->pendienteUnidad()) · <strong class="{{ $d->diasRestantes()<0?'text-danger':'' }}">{{ $d->diasRestantes()<0?'Vencido hace '.abs($d->diasRestantes()):'Restan '.$d->diasRestantes() }} días corridos</strong>@endif</p>
<p style="white-space:pre-wrap">{{ $d->instrucciones }}</p>
@if($d->motivo_anulacion)<p>Motivo de anulación: {{ $d->motivo_anulacion }}</p>@endif
@if($esUnidad && $abierta && $d->estado==='enviada')
<form method="POST" action="{{route('derivaciones.recibir',$d)}}">@csrf @method('PATCH')<button class="btn btn-primary">Confirmar recepción</button></form>
@endif
@if($esDireccion && $abierta && $d->pendienteUnidad())
<form method="POST" action="{{route('derivaciones.recordar',$d->requerimiento)}}">@csrf <input type="hidden" name="derivacion_id" value="{{$d->id}}"><button class="btn btn-outline-primary">Enviar recordatorio interno</button></form>
@endif
</div>
@if($esUnidad && $abierta && in_array($d->estado,['recibida','observada']))
<div class="panel p-4 mb-3"><h2 class="section-title">Enviar respuesta</h2>
<form method="POST" enctype="multipart/form-data" action="{{route('derivaciones.responder',$d)}}">@csrf
<label class="form-label">Respuesta a la solicitud</label><textarea class="form-control mb-3" name="mensaje" required maxlength="10000">{{old('mensaje')}}</textarea>
<label class="form-label">Documentos de respaldo (1 a 5 archivos, máximo 10 MB por archivo)</label><input class="form-control mb-3" type="file" name="archivos[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
<button class="btn btn-primary">Enviar respuesta a la dirección</button></form></div>
@endif
<div class="panel p-4 mb-3"><h2 class="section-title">Historial de respuestas</h2>
@forelse($d->respuestas as $r)
<div class="border-bottom py-3"><strong>Respuesta #{{$r->id}} · {{ucfirst($r->estado)}}</strong>
<p>{{ $r->autor->name }} — {{ $r->created_at->format('d/m/Y H:i') }}</p><p style="white-space:pre-wrap">{{$r->mensaje}}</p>
@foreach($r->documentos as $doc)<p><a href="{{route('documentos.descargar',$doc)}}">{{$doc->nombre_original}}</a></p>@endforeach
@if($r->revisada_el)<p>Revisión: {{$r->revisor?->name}} · {{$r->revisada_el->format('d/m/Y H:i')}}</p><p style="white-space:pre-wrap">{{$r->observaciones}}</p>@endif
@if($loop->first && $esDireccion && $abierta && $d->estado==='respondida' && $r->estado==='respondida')
<form method="POST" action="{{route('derivaciones.revisar',$d)}}">@csrf <input type="hidden" name="respuesta_id" value="{{$r->id}}">
<label class="form-label">Observaciones o fundamento de la revisión</label><textarea class="form-control mb-2" name="observaciones" required maxlength="4000"></textarea>
<button class="btn btn-success" name="decision" value="aceptada">Aceptar respuesta</button> <button class="btn btn-outline-danger" name="decision" value="observada">Devolver con observaciones</button></form>
@endif
</div>
@empty<p>No se han registrado respuestas.</p>@endforelse</div>
@if($esDireccion && $abierta && !in_array($d->estado,['aceptada','anulada']))
<div class="panel p-4"><h2 class="section-title">Anular derivación</h2><p>Conserva las respuestas y documentos anteriores. Esta acción da por terminada la solicitud interna.</p><form method="POST" action="{{route('derivaciones.anular',$d)}}">@csrf <label class="form-label">Motivo obligatorio</label><textarea class="form-control mb-2" name="motivo" required maxlength="4000"></textarea><button class="btn btn-outline-danger">Anular derivación</button></form></div>
@endif
<div class="panel p-4 mb-3"><h2 class="section-title">Prórrogas internas</h2>
<p>El plazo individual no cambia mientras la solicitud esté pendiente.</p>
@if($esUnidad && $abierta && \App\Http\Controllers\ProrrogaController::abierta($d->requerimiento) && in_array($d->estado,['recibida','observada'],true) && !$d->requerimiento->prorrogas()->where('derivacion_id',$d->id)->where('estado','solicitada')->exists())
@include('prorrogas.solicitar',['rutaSolicitud'=>route('derivaciones.prorrogas',$d)])
@endif
@forelse($d->requerimiento->prorrogas()->where('derivacion_id',$d->id)->get() as $p)
@include('prorrogas.ficha',['p'=>$p])
@empty<p>No hay solicitudes de prórroga.</p>@endforelse
</div>
@endsection
