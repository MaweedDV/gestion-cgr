# Etapa 5 — Bandejas y avisos de Contraloría

## Qué contiene
- Bandeja por área (Control, Jurídica, SIAD) y responsable con visibilidad basada en `ConsultaRequerimientos`.
- Avisos internos de nuevas asignaciones y plazos, con estado leído/no leído.
- Comando `php artisan cgr:generar-avisos` que crea recordatorios a 7, 3, 1 y 0 días y avisos diarios después de vencer. Los duplicados del mismo día se omiten por clave única.
- Corrección de la ruta `requerimientos.flujo`, que ahora apunta al método `ejecutar` existente.

## Requisitos
Este ZIP es un módulo incremental para una instalación Laravel existente, no contiene framework, `vendor`, `.env` ni un sistema de autenticación completo. Requiere PHP 8.2, MySQL, Laravel con autenticación y migraciones previas de etapas 1–4 aplicadas.

## Aplicación
1. Respaldar base de datos y código actuales; probar en desarrollo primero.
2. Copiar archivos del paquete al proyecto instalado, conservando `app/Models/User.php` local y las rutas de autenticación.
3. Ejecutar `php artisan migrate` y `php artisan optimize:clear`.
4. Ejecutar manualmente `php artisan cgr:generar-avisos` y comprobar el menú "Mis avisos" con un usuario asignado.
5. Programar el comando en el planificador Laravel (ver ejemplo). Sin programarlo, **no se generan automáticamente los avisos de plazos**.

En `routes/console.php` agregar:

```php
use Illuminate\Support\Facades\Schedule;
Schedule::command('cgr:generar-avisos')->dailyAt('08:00')->withoutOverlapping();
```

En el servidor programar una única tarea cron:

```cron
* * * * * cd /ruta/al/proyecto && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Ajustar la zona horaria de `config/app.php` a `America/Santiago` según configuración institucional; verificar que cron y PHP utilicen la zona correcta. En Windows, emplear el Programador de tareas para invocar `schedule:run` una vez por minuto.

## Alcances y precauciones
- Los avisos de esta versión son **internos**, visibles después de ingresar al sistema; no envían correos ni mensajes SMS.
- No se envían documentos ni respuestas a CGR desde esta aplicación.
- Un aviso antiguo puede permanecer en la lista aunque el requerimiento cambie de estado: es un registro histórico, no un indicador de incumplimiento actual.
- Antes de producción: pruebas de permisos y de flujos por perfil, auditoría, recuperación de contraseñas, accesibilidad, seguridad documental y política de retención.
