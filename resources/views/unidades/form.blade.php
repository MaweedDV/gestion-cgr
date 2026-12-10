@extends('layouts.cgr')
@section('titulo',$unidad?'Editar unidad':'Nueva unidad')
@section('cabecera_titulo',$unidad?'Editar unidad municipal':'Registrar unidad municipal')
@section('cabecera_subtitulo','Datos oficiales para futuras derivaciones y notificaciones')
@section('contenido')
<div class="panel p-4">
    <form method="post" action="{{$unidad?route('unidades.update',$unidad):route('unidades.store')}}">@csrf @if($unidad)@method('PUT')@endif
        <div class="row g-3">
            <div class="col-md-8"><label for="nombre" class="form-label">Nombre oficial</label><input id="nombre" required maxlength="150" name="nombre" class="form-control" value="{{old('nombre',$unidad?->nombre)}}"></div>
            <div class="col-md-4"><label for="sigla" class="form-label">Sigla</label><input id="sigla" required maxlength="30" name="sigla" class="form-control" value="{{old('sigla',$unidad?->sigla)}}"></div>
            <div class="col-md-8"><label for="correo" class="form-label">Correo institucional (opcional)</label><input id="correo" type="email" maxlength="255" name="correo" class="form-control" value="{{old('correo',$unidad?->correo)}}"><div class="form-text">Se utilizará en la futura etapa de notificaciones.</div></div>
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Guardar</button><a href="{{route('unidades.index')}}" class="btn btn-outline-secondary">Cancelar</a></div>
    </form>
</div>
@endsection
