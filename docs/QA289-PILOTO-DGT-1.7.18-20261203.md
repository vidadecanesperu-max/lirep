# LIREP QA289 | Piloto DGT Perú en 1.7.18 — 2026-12-03

## Evidencia de publicación y actualización
- El usuario confirmó la publicación manual protegida QA274 del release `lirep-wp-v1.7.18`, workflow GitHub `47228303954` concluido con éxito, paquete `lirep.zip` y manifiesto SHA-256 publicados.
- WordPress conectado `dgtperu.com`: antes de la operación, inventario fuente **live** confirmó LIREP **1.7.17** activo.
- Jetpack Backup: `unavailable / no_site_found`; no afirmar backup integral del sitio.
- Instalación por conector WordPress, solo dominio piloto `dgtperu.com`: ZIP oficial `https://github.com/vidadecanesperu-max/lirep/releases/download/lirep-wp-v1.7.18/lirep.zip`, overwrite true (reemplazo de archivos sin desinstalación).
- Respuesta: `status: uploaded`, versión **1.7.18**, `active: true`.
- Consulta **live** posterior confirmó `lirep/lirep`, **1.7.18 activo**, sin actualización pendiente.
- Los otros siete dominios **no fueron actualizados**.
- No hubo escritura de expedientes ni reclamaciones, ni cambios en Supabase, Workers o credenciales.

## Aceptación pendiente de Remote Manager
1. La nueva página `https://dgtperu.com/wp-admin/options-general.php?page=lirep-remote-manager` debe abrirse con una sesión auténtica de un administrador WordPress.
2. Desde `https://lirep.360insol.com/soporte.html`, elegir DGT Perú > Remote Manager y **generar un código NUEVO**: el código que el usuario mostró anteriormente en una captura fue invalidado en Supabase.
3. El administrador de DGT debe introducirlo en Ajustes > LIREP Remote Manager y **marcar voluntariamente el consentimiento**. Ningún operador central puede simular ese consentimiento.
4. Validar en la consola `Autorizado`, versión `1.7.18`, `última comunicación`. La autorización **solo permite vinculación/telemetría/revocación**; no escritura remota sin sesión WordPress.
5. No distribuir a los otros siete dominios ni afirmar 100% de actualización remota hasta aceptación de piloto y canal independiente de comandos con consentimiento granular.

**Resultado:** QA289 instalación piloto WordPress 1/8 PASS; consentimiento y telemetría punta a punta PENDIENTES.
