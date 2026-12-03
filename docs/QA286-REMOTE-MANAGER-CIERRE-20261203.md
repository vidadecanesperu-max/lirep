# LIREP QA286 — Remote Manager con consentimiento explícito (03-12-2026)

## Implementado
- PR #58 fusionado: SuperAdmin en `https://lirep.360insol.com/soporte.html` incluye botones Remote Manager por organización/dominio, generación de códigos temporales, consulta de instalaciones/versión/último contacto, revocación directa.
- Código de autorización de 256 bits, válido 15 minutos y un solo uso; cliente debe ingresarlo en **su WordPress** con sesión administrativa y consentimiento expreso. Nunca se solicita la contraseña del cliente a SuperAdmin.
- Plugin WordPress `1.7.18-RC1` (candidato, **NO** comercializado): `Ajustes → LIREP Remote Manager`, token único guardado sin autoload, heartbeat, revocación.
- Base LIREP proyecto `hiidqmrgrioidvemixfe`: migración `qa286_remote_consent` aplicada. Tres tablas con RLS; `anon` y `authenticated` sin permisos directos SELECT. RPC propietario global solo con `auth.uid()` + `lirep_admin_is_owner()`; RPC de vinculación/heartbeat/revocación de agente solo a `service_role`.
- Edge Function aislada `lirep-remote-manager` v1 ACTIVE, `verify_jwt=false` con comprobación interna de código 256 bits o credencial de agente 256 bits, almacenada en BBDD **solo como SHA-256**. Prohíbe CORS genérico y limita tamaño de solicitudes.
- QA diferencial navegación/seguridad/ZIP/rollback PASS; WordPress 7.1.4 + Elementor Free runtime QA PASS; despliegue Cloudflare Pages `47187019797` SUCCESS.

## Precisión de alcance
**QA286 cumple autorización remota para INVENTARIO/TELEMETRÍA/REVOCACIÓN, no habilita operaciones remotas de escritura.**
- No se ha instalado `1.7.18-RC1` en WordPress de ningún cliente, no se publicó GitHub Release comercial ni se alteraron las 8 instalaciones 1.7.16/1.7.17.
- Para actualizar, restaurar o descargar un ZIP remoto sin credenciales WP, hace falta **QA287**: autorización granular del titular, cola de comandos con consentimiento y cron fiable, auditoría/reintentos, backup fuera de webroot y almacenamiento central cifrado/privado con acceso owner-only y recuperación verificada.
- La prueba de autorización real WordPress → Edge → Supabase está pendiente hasta instalar candidato o release tras aprobación aislada en piloto restaurable.
- No hay acceso general a WordPress, no se pueden ver contraseñas y no se han escrito reclamaciones.

## Política
Plataformas gratuitas, sin tokens privados en JS/PHP, aislamiento de dominios, NRP-01, QA diferencial, sin repetir SOAP ni envíos de reclamaciones, sin cambios sobre versiones ya certificadas.