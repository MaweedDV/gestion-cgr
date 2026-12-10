# Gestión-CGR — etapa 6.1: catálogo de unidades

Paquete incremental sobre el ZIP gestion-cgr-main del commit 5ce937fef076ac6c202b11149d8b872aa52d0547. No contiene .env ni datos de producción. No reemplaza el proyecto completo.

## Instalación local

1. Respaldar archivos y base de datos. Verificar `git status` y trabajar en la rama `mejoras-seguimiento-cgr`. Si existe código posterior al ZIP original, comparar antes de sobrescribir los archivos.
2. Extraer el contenido del ZIP de actualización dentro de `C:\laragon\www\gestion-cgr`, conservando la estructura de carpetas.
3. Ejecutar desde PowerShell en esa carpeta:

```powershell
php artisan optimize:clear
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
php artisan route:list --path=unidades
php artisan view:clear
```

No ejecutar `migrate:fresh` ni seeders de demostración sobre bases de datos existentes. No se requieren nuevas dependencias ni compilación de frontend para esta etapa.

## Validación manual

- Ingresar como administrador activo y abrir Unidades municipales.
- Registrar nombres y siglas oficiales (por ejemplo, CONTROL, JUR, DAF, DOM), confirmándolos con el municipio. El catálogo se instala vacío para no crear unidades ficticias ni asignaciones equivocadas.
- Editar y buscar unidades; intentar registrar una sigla duplicada; desactivar y reactivar una unidad.
- Abrir Usuarios y perfiles. Editar un funcionario existente y seleccionar su unidad oficial. El texto anterior queda visible hasta vincularlo; no se realiza una asignación automática. Al vincular, el campo antiguo se sincroniza con el nombre oficial para conservar compatibilidad.
- Verificar que los perfiles operativos requieren unidad y que una unidad inactiva no puede asignarse a nuevos funcionarios. Una vinculación existente a una unidad inactiva puede conservarse mientras se regulariza. Desactivar unidad no desactiva sus usuarios.
- Verificar que un usuario no administrador no ve el menú y recibe HTTP 403 al intentar entrar directamente.

## Pruebas automatizadas (solo base de datos desechable)

La clase usa RefreshDatabase, que puede eliminar las tablas de la base de pruebas. Nunca ejecutar en una base real. Para usar SQLite en memoria, instalar/habilitar pdo_sqlite y verificar que no exista una configuración cacheada. En PowerShell:

```powershell
php artisan config:clear
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
php artisan test --filter=UnidadesCgrTest
Remove-Item Env:DB_CONNECTION,Env:DB_DATABASE,Env:APP_ENV
```

Si existe DB_URL en el entorno o .env, eliminarlo de la configuración de pruebas antes de ejecutar. Confirmar que la conexión efectiva sea SQLite en memoria. Alternativamente usar una base MySQL exclusivamente de pruebas con credenciales propias.

## Alcance y pendientes

Se agrega catálogo con nombre, sigla, correo, estado y cantidad de funcionarios; asociación por unidad_id; permisos de administrador; filtros y validaciones. No se implementan todavía encargados titulares/suplentes, derivaciones, correos, prórrogas ni cambios en los permisos de expedientes. No se ha modificado GitHub ni producción. Se ha verificado sintaxis PHP, no se han ejecutado las pruebas Laravel por ausencia de dependencias en el entorno de preparación.
