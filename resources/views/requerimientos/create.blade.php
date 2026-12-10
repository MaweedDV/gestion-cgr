@extends('layouts.cgr')
@section('titulo','Nuevo requerimiento')
@section('cabecera_titulo','Registrar nuevo requerimiento')
@section('cabecera_subtitulo','Ingreso inicial de un oficio o requerimiento asociado a Contraloría')
@section('contenido')
<div class="panel p-4">
    <div class="mb-4">
        <div class="section-title">Formulario de ingreso</div>
        <p class="section-subtitle">Complete los datos principales para crear el expediente y asignar responsables</p>
    </div>

    <form method="post" action="{{ route('requerimientos.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Área</label>
                <select class="form-select" name="area" required>
                    <option value="">Seleccione</option>
                    @foreach(['control'=>'Dirección de Control','juridica'=>'Dirección Jurídica','siad'=>'SIAD'] as $valor=>$nombre)
                        @if(in_array($valor,$areas,true))
                            <option value="{{ $valor }}" @selected(old('area',count($areas)===1?$areas[0]:'')===$valor)>{{ $nombre }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tipo de requerimiento</label>
                <select class="form-select" name="tipo" required>
                    <option value="">Seleccione</option>
                    @foreach($tiposPorArea as $areaTipo=>$tipos)
                        @foreach($tipos as $v=>$l)
                            <option data-area="{{ $areaTipo }}" value="{{ $v }}" @selected(old('tipo')===$v)>{{ $l }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Prioridad</label>
                <select class="form-select" name="prioridad" required>
                    @foreach(['normal'=>'Normal','alta'=>'Alta','urgente'=>'Urgente'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('prioridad')===$v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Número de oficio</label>
                <input class="form-control" name="numero_oficio" value="{{ old('numero_oficio') }}" placeholder="Ej.: Oficio N° 1234">
            </div>
            <div class="col-md-8">
                <label class="form-label">Asunto</label>
                <input class="form-control" name="asunto" value="{{ old('asunto') }}" required placeholder="Descripción breve del requerimiento">
            </div>
            <div class="col-12">
                <label class="form-label">Descripción</label>
                <textarea class="form-control" name="descripcion" rows="4" placeholder="Detalle del requerimiento, antecedentes o indicaciones internas">{{ old('descripcion') }}</textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Fecha de recepción</label>
                <input class="form-control" type="date" name="fecha_recepcion" value="{{ old('fecha_recepcion', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Plazo CGR</label>
                <input class="form-control" type="date" name="fecha_limite" value="{{ old('fecha_limite') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Plazo interno</label>
                <input class="form-control" type="date" name="fecha_limite_interna" required value="{{ old('fecha_limite_interna') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Responsable inicial</label>
                <select class="form-select" name="responsable_id">
                    <option value="">Sin asignar</option>
                    @foreach($usuarios as $u)
                        <option data-rol="{{ $u->rol }}" value="{{ $u->id }}" @selected(old('responsable_id')==$u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Unidad responsable</label>
                <input class="form-control" name="unidad_responsable" value="{{ old('unidad_responsable') }}" placeholder="Ej.: Dirección Jurídica / Unidad Técnica">
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary">Guardar requerimiento</button>
            <a href="{{ route('requerimientos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
<script>
(() => {
    const area = document.querySelector('select[name="area"]');
    const tipo = document.querySelector('select[name="tipo"]');
    const responsable = document.querySelector('select[name="responsable_id"]');
    const opcionesTipo = [...tipo.options].map(o => o.cloneNode(true));
    const opcionesResponsable = [...responsable.options].map(o => o.cloneNode(true));
    function filtrar(select, opciones, atributo, valor) {
        const anterior = select.value;
        select.replaceChildren(...opciones.filter(o => !o.value || o.dataset[atributo] === valor).map(o => o.cloneNode(true)));
        select.value = [...select.options].some(o => o.value === anterior) ? anterior : '';
    }
    function actualizar() {
        filtrar(tipo, opcionesTipo, 'area', area.value);
        filtrar(responsable, opcionesResponsable, 'rol', area.value === 'juridica' ? 'direccion_juridica' : (area.value ? 'direccion_control' : ''));
    }
    area.addEventListener('change', actualizar);
    actualizar();
})();
</script>
@endsection
