# Ajustes previos a etapa 6.7
Aplicar después de 6.6. Respaldar los archivos y comparar cambios locales antes de reemplazar. No requiere migración ni compilación Vite.
- Jurídica: recepción → análisis → derivación múltiple. Se elimina la acción definir_plazo; los expedientes antiguos en plazo_definido siguen siendo compatibles.
- Alta de requerimientos: administrador elige área; Control elige Control/SIAD; Jurídica solo Jurídica. Tipos y responsables se filtran por área y se validan en el servidor. El plazo interno es obligatorio y no puede superar el oficial cuando existe; el plazo oficial sigue siendo opcional para expedientes sin vencimiento formal.
- Los permisos de consulta de expedientes existentes no se cambian en este paquete. La reasignación posterior tampoco se modifica.
- Correo: el comando EnviarCorreosCgr ya genera enlaces con route(). En CLI Laravel usa APP_URL. Configurar en el .env del servidor APP_URL=https://DOMINIO_REAL (sin publicar credenciales). Ejecutar php artisan optimize:clear y php artisan config:cache; reiniciar schedule:work si se usa. Comprobar config('app.url') y route('avisos.index') desde Tinker; efectuar prueba real. Los correos ya enviados no se modifican.
- Pruebas: php artisan view:cache; php artisan test --filter=IngresoAreaCgrTest únicamente con base de pruebas aislada. Verificar formulario con cada perfil y derivar un expediente Jurídica desde análisis y otro histórico desde plazo_definido.
- La etapa 6.7 (Oficina de Partes) no forma parte de este parche.
