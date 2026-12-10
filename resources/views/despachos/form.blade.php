@if(\App\Http\Controllers\DespachoController::puedeSolicitar($requerimiento,auth()->user()))
<div class="panel p-3 mb-4"><h5>Remitir a Oficina de Partes</h5><p>Seleccione la respuesta oficial previamente adjuntada. No se realiza envío externo desde esta acción.</p>
<form method="post" action="{{route('despachos.solicitar',$requerimiento)}}">@csrf
<label class="form-label">Respuesta oficial</label><select name="documento_id" class="form-select mb-2" required><option value="">Seleccione</option>
@foreach($requerimiento->documentos->whereNull('respuesta_derivacion_id') as $doc)
<option value="{{$doc->id}}">{{$doc->nombre_original}}</option>
@endforeach
</select><label class="form-label">Instrucciones de despacho</label><textarea name="observacion" class="form-control mb-2" required maxlength="4000"></textarea><button class="btn btn-primary">Remitir a Oficina de Partes</button></form></div>
@endif
@if($requerimiento->etapa_flujo==='despacho_pendiente')
<div class="panel p-3 mb-4"><h5>Pendiente de despacho oficial</h5>
@php
$solicitudDespacho=$requerimiento->movimientosFlujo->firstWhere('accion','solicitar_despacho');
$documentoDespacho=$requerimiento->documentos->firstWhere('id',$solicitudDespacho?->documento_cgr_id);
@endphp
@if($documentoDespacho)
<p>Respuesta oficial: <a href="{{route('documentos.descargar',$documentoDespacho)}}">{{$documentoDespacho->nombre_original}}</a></p>
@endif
@if(\App\Http\Controllers\DespachoController::puedeFinalizar($requerimiento,auth()->user()))
<form method="post" enctype="multipart/form-data" action="{{route('despachos.finalizar',$requerimiento)}}">@csrf
<p>Registre el envío efectivamente realizado. La fecha de registro se genera automáticamente.</p>
<label class="form-label">Referencia del comprobante</label><input name="referencia" class="form-control mb-2" required maxlength="160">
<label class="form-label">Medio de despacho</label><select name="medio" class="form-select mb-2" required><option value="plataforma_cgr">Plataforma CGR</option><option value="correo_institucional">Correo institucional</option><option value="oficio_fisico">Oficio físico</option><option value="otro">Otro</option></select>
<label class="form-label">Fecha efectiva de envío externo</label><input type="date" name="fecha_envio" class="form-control mb-2" value="{{now('America/Santiago')->toDateString()}}" max="{{now('America/Santiago')->toDateString()}}" required>
<label class="form-label">Comprobante de envío (PDF o imagen)</label><input type="file" name="comprobante" class="form-control mb-3" accept=".pdf,.png,.jpg,.jpeg" required>
<button class="btn btn-success" onclick="return confirm('¿Confirma que el despacho oficial fue realizado? El expediente quedará finalizado.')">Registrar despacho y finalizar</button></form>
@endif
</div>
@endif
