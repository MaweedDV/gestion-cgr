# Etapa 6.7 — Oficina de Partes
Aplicar después de ajustes 6.6.1. Respaldar y comparar archivos locales. No necesita migraciones: usa rol string, movimientos_flujo y documentos_cgr existentes.
Crear usuario oficina_partes asociado a Secretaría Municipal. La dirección registra respuesta final, selecciona documento oficial y remite a despacho. Jurídica desde envio_pendiente o seguimiento histórico; Control/SIAD desde respuesta_registrada. Oficina de Partes registra comprobante y fecha efectiva; fecha de actuación automática. No envía externamente a CGR.
Pruebas: ingreso filtrado, solicitud con derivaciones pendientes rechazada, solicitud con prórroga pendiente rechazada, otro perfil no cierra, comprobante obligatorio, cierre y correo, expediente previo cerrado permanece cerrado. Revisar compilación Blade y pruebas funcionales.
APP_URL local se mantiene; en producción configurar dominio HTTPS confirmado y reiniciar scheduler.
Pendiente: despacho independiente de prórrogas oficiales, devolución de despacho, política especial de expedientes informativos sin envío, permisos de lectura institucionales definitivos y pruebas integrales.
