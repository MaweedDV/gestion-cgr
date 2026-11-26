# Verificación de puesta en marcha (pendiente)

- [ ] `composer install` concluye satisfactoriamente con PHP 8.2.
- [ ] `php artisan route:list` registra login, dashboard, flujos, avisos y usuarios.
- [ ] `php artisan migrate:fresh --seed` **solo en desarrollo** crea todas las tablas.
- [ ] Login correcto; contraseña errada y usuario desactivado son rechazados.
- [ ] Perfil unidad no accede a expedientes ajenos (listado, detalle, descargas, flujo).
- [ ] Administración usuarios solo accesible al rol administrador.
- [ ] Crear requerimiento de Control, Jurídica y SIAD.
- [ ] Registrar documentos, derivaciones, observaciones, prórrogas y actuaciones; verificar auditoría.
- [ ] No se permite registrar envío sin referencia, fecha y documento.
- [ ] Probar transiciones inválidas, usuarios sin permisos y expedientes cerrados.
- [ ] Comando diario genera avisos sin duplicados y registra lectura.
- [ ] Probar dashboard, exportación CSV y plazos con fechas límite.
- [ ] Confirmar reglas institucionales para prórrogas y aprobación de respuesta.
- [ ] Comprobar mobile, contraste, logo, sesión, respaldo y HTTPS.
