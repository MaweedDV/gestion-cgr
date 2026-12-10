# Etapa 6.5 — Avisos y correo
Aplicar sobre 6.4 con su corrección Blade. No contiene ni reemplaza show.blade.php del expediente. Respaldar BD y código; copiar archivos, ejecutar optimize:clear, migrate --pretend y migrate. No usar migrate:fresh.

En .env local: MAIL_MAILER=log, MAIL_FROM_ADDRESS=cgr@example.test, MAIL_FROM_NAME="Gestión CGR", APP_URL=http://gestion-cgr.test. Limpiar caché. Crear una derivación nueva y ejecutar php artisan cgr:enviar-correos; revisar storage/logs/laravel.log (o canal configurado). El estado simulado no implica entrega. Avisos históricos no se reenvían. Los avisos nuevos quedan pendientes en BD; no se utiliza queue:work para esta bandeja.

php artisan cgr:generar-avisos
php artisan cgr:avisos-derivaciones
php artisan cgr:enviar-correos
php artisan schedule:list
php artisan schedule:work

El último comando debe mantenerse activo en desarrollo. En producción programar schedule:run cada minuto con el PHP y directorio correctos. SMTP real requiere autorización, configuración de remitente y cuentas institucionales; usar MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD y MAIL_FROM_ADDRESS según proveedor, no compartir credenciales. No usar failover a log si se necesita constancia de envío real. Los correos contienen un enlace y, para alertas de derivación, la fecha límite, pero no documentos ni antecedentes. Los enlaces exigen autenticación y permisos. Los correos simulados no se reenvían automáticamente al cambiar SMTP. Estado enviado significa aceptación por el transporte, no recepción confirmada. Hasta cinco intentos, con esperas crecientes; si el proceso se interrumpe después de SMTP y antes de registrar el éxito puede haber duplicados. Avisos de plazo: 5,3,1,0 y diariamente vencidos, más el aviso oficial existente a 7 días. Días corridos, 08:00 Chile. Parámetros fijos por ahora. La campana muestra cantidad sin leer al cargar la página y abre Mis avisos. No es push en tiempo real.

Pruebas: usar una BD de pruebas aislada, nunca la BD real con RefreshDatabase. Ejecutar php artisan test --filter=NotificacionesCgrTest. El entorno de preparación no incluye vendor; las pruebas Laravel no se ejecutaron aquí. Consultar estados de correo en avisos_cgr mediante SQL: SELECT correo_estado, COUNT(*) FROM avisos_cgr GROUP BY correo_estado; historial de intentos agregado, no bitácora por intento ni panel administrativo todavía.
