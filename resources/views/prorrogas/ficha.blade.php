<div class="border-bottom py-3">
 <strong>Prórroga #{{ $p->id }} — {{ $p->derivacion_id ? 'Interna' : 'Oficial CGR / registro anterior' }} · {{ ucfirst($p->estado) }}</strong>
 <p>Solicitada por {{ $p->solicitante?->name ?? 'Sin registro' }} el {{ $p->created_at->format('d/m/Y H:i') }}</p>
 <p>Plazo anterior: {{ $p->fecha_anterior?->format('d/m/Y') ?? 'Sin registro histórico' }} · Fecha solicitada: {{ $p->nueva_fecha_solicitada->format('d/m/Y') }} · Fecha autorizada: {{ $p->nueva_fecha_aprobada?->format('d/m/Y') ?? 'Sin aprobación' }}</p>
 <p style="white-space:pre-wrap">{{ $p->motivo }}</p>
 @if($p->ruta_respaldo)
 <p><a href="{{ route('prorrogas.descargar',[$p,'respaldo']) }}">{{ $p->nombre_respaldo }}</a></p>
 @endif
 @if($p->resuelto_el)
 <p>Registrada por {{ $p->resolutor?->name }} el {{ $p->resuelto_el->format('d/m/Y H:i') }}</p>
 <p>{{ $p->observaciones_resolucion }}</p>
 @endif
 @if($p->referencia_oficial)<p>Referencia CGR: {{ $p->referencia_oficial }}</p>@endif
 @if($p->ruta_resolucion)<p><a href="{{ route('prorrogas.descargar',[$p,'resolucion']) }}">{{ $p->nombre_resolucion }}</a></p>@endif
 @if($p->estado==='solicitada' && \App\Http\Controllers\ProrrogaController::direccion($p->requerimiento,auth()->user()) && \App\Http\Controllers\ProrrogaController::abierta($p->requerimiento) && (!$p->derivacion_id || \App\Http\Controllers\RespuestaDerivacionController::esDireccion($p->derivacion,auth()->user())))
 <form method="post" enctype="multipart/form-data" action="{{ route('prorrogas.resolver',$p) }}" class="mt-3">
 @csrf
 @if(!$p->derivacion_id)
 <p class="text-muted">Registrar exclusivamente una resolución emitida por Contraloría. No equivale a aprobar una ampliación municipal.</p>
 <label class="form-label">Referencia oficial CGR</label><input name="referencia_oficial" class="form-control mb-2" required maxlength="255">
 @endif
 <label class="form-label">Resolución</label><select name="estado" class="form-select mb-2" required><option value="aprobada">Aprobada</option><option value="rechazada">Rechazada</option></select>
 <label class="form-label">Nueva fecha autorizada (solo aprobación)</label><input type="date" name="nueva_fecha_aprobada" class="form-control mb-2">
 <label class="form-label">Fundamento de la resolución</label><textarea name="observaciones" class="form-control mb-2" maxlength="4000" required></textarea>
 <label class="form-label">Documento de resolución {{ $p->derivacion_id ? '(opcional)' : '(obligatorio)' }}</label><input type="file" name="resolucion" class="form-control mb-2" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg" @if(!$p->derivacion_id) required @endif>
 <button class="btn btn-outline-primary">Registrar resolución</button>
 </form>
 @endif
</div>
