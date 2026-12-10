# Etapa 6.2 — Derivaciones múltiples (entorno de desarrollo)
Aplicar sobre etapa 6.1, con respaldo y rama de pruebas. Copiar archivos conservando rutas; comparar cambios locales antes de reemplazar.

    php artisan optimize:clear
    php artisan migrate --pretend
    php artisan migrate
    php artisan route:list --path=derivaciones

No usar migrate:fresh. Para pruebas automatizadas usar exclusivamente una BD de pruebas aislada (RefreshDatabase puede borrar datos): `php artisan test --filter=DerivacionesCgrTest`.

## Prueba manual
1. Vincular funcionarios activos con perfil unidad a dos unidades activas distintas. Crear o usar un requerimiento de prueba, con plazo interno general y CGR válidos. Jurídica: etapa plazo definido; Control/SIAD: etapa seguimiento.
2. Ingresar como Dirección responsable (no administrador). En detalle, Nueva derivación múltiple. Seleccionar dos unidades, indicar instrucciones y fechas diferentes. Revisar bandeja y detalle. El plazo oficial no cambia.
3. Ingresar como funcionario de cada unidad. Revisar Mis avisos y Derivaciones internas. Confirmar recepción. No debe ver instrucciones de otra unidad en la nueva bandeja. La dirección ve la recepción y fecha.
4. Intentar duplicar una unidad o superar el plazo general: debe rechazarse todo el lote.

## Alcance y restricciones
La dirección responsable se determina por área (SIAD se asigna a Control), no por creador. Administrador consulta, no deriva. Una derivación por unidad y expediente; futuras correcciones/prórrogas se harán en etapas posteriores. Fechas en días corridos, con fecha de referencia de Santiago. Avisos internos existentes, sin correo. No se otorga acceso al expediente completo a los nuevos destinatarios. Los permisos históricos del expediente no se modifican en esta entrega.
La acción antigua derivar queda reemplazada. Jurídica avanza a esperando antecedentes al crear derivaciones. Control y SIAD conservan seguimiento. Con nuevas derivaciones pendientes se bloquea registrar respuesta/recibir antecedentes/cerrar en el flujo original. La respuesta por unidad, adjuntos, aceptación y anulación aún no están disponibles: **no desplegar en producción hasta completar esas funciones**. Los expedientes antiguos sin derivaciones individuales no se migran automáticamente.
