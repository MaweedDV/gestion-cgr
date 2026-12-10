@extends('layouts.cgr')
@section('cabecera_titulo','Derivaciones internas')
@section('cabecera_subtitulo','Bandeja de solicitudes de antecedentes y recepción por unidad')
@section('contenido')
<div class="panel p-4">
@forelse($items as $d)
<div class="border-bottom py-3">
<h2 class="section-title">{{ $d->requerimiento->folio }} — {{ $d->unidad->nombre }}</h2>
<p class="mb-1">Origen: {{ $d->direccion_origen==='direccion_juridica'?'Dirección Jurídica':'Dirección de Control' }} · Enviado por {{ $d->emisor->name }} · {{ $d->created_at->format('d/m/Y H:i') }}</p>
<p class="mb-1">Estado: {{ ucfirst($d->estado) }} · Plazo individual: {{ $d->fecha_limite->format('d/m/Y') }} @if($d->pendienteUnidad() && $d->requerimiento->estado!=='finalizado') · <strong class="{{ $d->diasRestantes()<0?'text-danger':'' }}">{{ $d->diasRestantes()<0?'Vencido hace '.abs($d->diasRestantes()):'Restan '.$d->diasRestantes() }} días corridos</strong>@endif</p>
<p style="white-space:pre-wrap">{{ $d->instrucciones }}</p>
@if($d->recibida_el)<p>Recibida: {{ $d->recibida_el->format('d/m/Y H:i') }} por {{ $d->receptor?->name }}</p>@endif
@if(auth()->user()->rol==='unidad' && $d->estado==='enviada' && $d->requerimiento->estado!=='finalizado')<form method="POST" action="{{route('derivaciones.recibir',$d)}}">@csrf @method('PATCH')<button class="btn btn-primary">Confirmar recepción</button></form>@endif
<a class="btn btn-outline-primary btn-sm" href="{{route('derivaciones.show',$d)}}">Ver derivación y respuestas</a>
@if(auth()->user()->rol!=='unidad')<a href="{{route('requerimientos.show',$d->requerimiento)}}">Abrir expediente</a>@endif
</div>
@empty <p class="empty-state">No hay derivaciones para su perfil.</p> @endforelse
{{ $items->links() }}
</div>
@endsection
