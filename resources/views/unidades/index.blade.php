@extends('layouts.cgr')
@section('titulo','Unidades municipales')
@section('cabecera_titulo','Unidades municipales')
@section('cabecera_subtitulo','Catálogo oficial de destinatarios y funcionarios asociados')
@section('contenido')
<div class="d-flex justify-content-between align-items-center gap-3 mb-3 flex-wrap">
    <div><h2 class="section-title">Catálogo de unidades</h2><p class="section-subtitle">Registre las direcciones antes de vincular funcionarios.</p></div>
    <a class="btn btn-primary" href="{{route('unidades.create')}}">+ Nueva unidad</a>
</div>
<div class="panel p-4">
    <form method="get" class="row g-2 mb-4" action="{{route('unidades.index')}}">
        <div class="col-md-6"><label for="buscar" class="form-label">Buscar por nombre o sigla</label><input id="buscar" name="buscar" class="form-control" value="{{$buscar}}"></div>
        <div class="col-md-3"><label for="estado" class="form-label">Estado</label><select id="estado" name="estado" class="form-select"><option value="">Todas</option><option value="activas" @selected($estado==='activas')>Activas</option><option value="inactivas" @selected($estado==='inactivas')>Inactivas</option></select></div>
        <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Buscar</button><a href="{{route('unidades.index')}}" class="btn btn-outline-secondary">Limpiar</a></div>
    </form>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Sigla</th><th>Nombre</th><th>Correo institucional</th><th>Funcionarios</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
    @forelse($unidades as $unidad)
        <tr><td>{{$unidad->sigla}}</td><td>{{$unidad->nombre}}</td><td>{{$unidad->correo ?? '—'}}</td><td>{{$unidad->funcionarios_count}}</td><td><span class="status-pill {{$unidad->activa?'status-respondido':'status-vencido'}}">{{$unidad->activa?'Activa':'Inactiva'}}</span></td><td><div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-primary btn-sm" href="{{route('unidades.edit',$unidad)}}">Editar</a><form method="post" action="{{route('unidades.estado',$unidad)}}">@csrf @method('PATCH')<input type="hidden" name="activa" value="{{$unidad->activa?0:1}}"><button class="btn btn-outline-secondary btn-sm" onclick="return confirm('¿Confirma el cambio de estado de esta unidad? Los funcionarios conservarán su acceso.')">{{$unidad->activa?'Desactivar':'Activar'}}</button></form></div></td></tr>
    @empty <tr><td colspan="6" class="empty-state">No se encontraron unidades.</td></tr> @endforelse
    </tbody></table></div>
    {{$unidades->links()}}
    <a class="btn btn-outline-primary mt-3" href="{{route('usuarios.index')}}">Vincular funcionarios desde Usuarios y perfiles</a>
</div>
@endsection
