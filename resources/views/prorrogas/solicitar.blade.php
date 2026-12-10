<form method="post" enctype="multipart/form-data" action="{{ $rutaSolicitud }}">
 @csrf
 <label class="form-label">Nueva fecha solicitada</label>
 <input type="date" name="nueva_fecha_solicitada" class="form-control mb-2" required>
 <label class="form-label">Fundamento de la solicitud</label>
 <textarea name="motivo" class="form-control mb-2" maxlength="4000" required></textarea>
 <label class="form-label">Documento de respaldo (opcional, máximo 10 MB)</label>
 <input type="file" name="respaldo" class="form-control mb-3" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
 <button class="btn btn-outline-primary">Registrar solicitud de prórroga</button>
</form>
