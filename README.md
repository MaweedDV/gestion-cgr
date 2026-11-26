# Sistema Municipal de Gestión de Requerimientos CGR — Puerto Montt

Proyecto Laravel 12 estructurado para **PHP 8.2 + MySQL 8**, con interfaz en español y logo institucional aportado por el usuario. Integra los módulos de las etapas 1 a 5.

## Incluye

- Inicio/cierre de sesión (sin registro público).
- Usuarios y perfiles: administrador, Dirección de Control, Dirección Jurídica y unidad municipal.
- Requerimientos, asignación, flujo de actuaciones, adjuntos privados y prórrogas.
- Panel principal, bandeja, control de plazos, reportes CSV compatibles con Excel.
- Avisos internos, comando `cgr:generar-avisos` y programación diaria.

## Instalación local paso a paso

**Requisitos:** PHP 8.2 con extensiones habituales de Laravel (mbstring, pdo_mysql, openssl, fileinfo, tokenizer, xml, ctype); Composer 2; MySQL 8; conexión a internet para descargar dependencias. El archivo ZIP **no incluye la carpeta `vendor`** ni un archivo `.env` con credenciales.

1. Descomprima el proyecto en una carpeta local, por ejemplo `C:\proyectos\gestion-cgr`.
2. Abra PowerShell en la carpeta donde está `composer.json`.
3. Instale dependencias:
   ```powershell
   composer install
   ```
4. Copie el ejemplo de configuración:
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
5. En MySQL cree base de datos y usuario con privilegios limitados:
   ```sql
   CREATE DATABASE cgr_puerto_montt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'cgr_local'@'localhost' IDENTIFIED BY 'REEMPLAZAR_CON_CLAVE_SEGURA';
   GRANT ALL PRIVILEGES ON cgr_puerto_montt.* TO 'cgr_local'@'localhost';
   ```
6. Abra `.env` y ajuste `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL`, `APP_TIMEZONE=America/Santiago`.
7. Cree las tablas:
   ```powershell
   php artisan migrate
   ```
8. **Solo en desarrollo:** declare una clave de pruebas de al menos 16 caracteres en `CGR_SEED_PASSWORD` del `.env` y ejecute:
   ```powershell
   php artisan db:seed
   ```
   Las cuentas iniciales de prueba son `admin.cgr@example.test`, `control.cgr@example.test`, `juridica.cgr@example.test` y `unidad.cgr@example.test`. Todas usan la contraseña configurada en `CGR_SEED_PASSWORD`; cámbiela antes de usar datos reales. En producción **no ejecute este seeder**.
9. Inicie el servidor local:
   ```powershell
   php artisan serve
   ```
10. Abra `http://127.0.0.1:8000/ingresar`.

## Avisos internos

Para probar los recordatorios manualmente:

```powershell
php artisan cgr:generar-avisos
```

El programador está definido en `routes/console.php` para ejecutarlos diariamente a las 08:00. En producción configure una única entrada de cron para ejecutar `php artisan schedule:run` cada minuto. En Windows, programe el comando equivalente en el Programador de tareas.

## Recomendaciones de despliegue

- Configurar HTTPS y `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...` y `SESSION_SECURE_COOKIE=true`.
- **La raíz pública del servidor debe apuntar exclusivamente a la carpeta `public/`**; nunca a la raíz del proyecto.
- No publicar `.env`, `vendor`, `storage/app/private` ni respaldos.
- Mantener documentos CGR en almacenamiento privado y respaldos cifrados.
- Revisar restricciones por dirección y usuario, perfiles de firma, procesos Bizagi y reglas de prórrogas con las unidades responsables.
- Verificar política institucional de conservación documental, bitácoras y control de acceso.
- No hay firma electrónica, envío directo a CGR ni integración automática SIAD. Los comprobantes externos se registran manualmente.

## Estado de verificación

Se revisó la sintaxis de todos los archivos PHP y la estructura del paquete. **No se ejecutaron `composer install`, migraciones reales, pruebas de interfaz o de envío de avisos** en este entorno, porque no hay Composer ni conexión al servidor MySQL del municipio. Se requiere prueba funcional local antes de producción.
