# LIREP QA284 | Cierre técnico y puerta de distribución comercial
Fecha 2026-12-03

## Verificado en GitHub
- PR #55 **fusionado**: QR PNG, QR SVG, aviso A4 PNG/PDF e inventario JSON disponibles por empresa desde `https://lirep.360insol.com/soporte`, sin cambios de WordPress.
- PR #56 **fusionado**: plugin WordPress `1.7.17` con `includes/fleet-support.php` (cookie WP, `update_plugins`, nonce, HTTPS, ventana con origen controlado).
- PR #57 **fusionado**: enlace de «Soporte remoto» por dominio en la consola.
- GitHub Actions run `47156062735`: WordPress 7.1.4 + Elementor Free **SUCCESS** (último commit de agente candidato).
- GitHub Actions run `47156062562`: empaquetado, PHP lint y QA diferencial respaldo, actualización y rollback **SUCCESS**.
- CI/navegación del agente `47156062840` y `47156062770`: **SUCCESS**.
- Publicación del panel: Cloudflare Pages run `47156555838` **SUCCESS**; CI main `47156554554` **SUCCESS**.
- En `main`, encabezado WordPress `Version: 1.7.17` comprobado después de la integración.

## Comportamientos operativos
1. El QR y el aviso A4 se generan localmente en el navegador y se descargan al equipo desde la Consola SuperAdmin por empresa/dominio.
2. El agente de soporte remoto requiere una sesión auténtica de **administrador WordPress** en cada dominio y versión del plugin 1.7.17; el operador global de Supabase no obtiene por ello permisos automáticos de escritura sobre instalaciones WordPress.
3. El respaldo ZIP de LIREP contiene **archivos del plugin y determinadas opciones WordPress**; se conserva en un directorio temporal privado fuera del webroot, con permisos restringidos, descarga con nonce y SHA-256; **no es una copia integral de la base de datos ni de la web**.
4. Actualización: versión oficial exacta mediante `lirep_release_info`, paquete SHA-256 verificado por el filtro ya existente, confirmación de la acción, backup previo obligatorio, operación limitada a un sitio, bloqueo de operaciones concurrentes.
5. Reversión: ZIP SHA-256, control de identificador y hostname, restitución de archivos y opciones; toda anomalía bloquea o devuelve error explícito.
6. La consola no almacena contraseñas WordPress y no usa servicios de pago.

## Pendientes que impiden declarar «100% comercial»
- **No está publicada aún** una versión oficial `lirep-wp-v1.7.17` por el workflow QA274 manual.
- Los ocho dominios, certificados previamente en **1.7.16**, **no han recibido** el agente 1.7.17 por ninguna de las integraciones mencionadas.
- Requiere instalación/autorización de WordPress por dominio, verificación del enlace de soporte remoto y prueba no destructiva de backup/descarga; actualización real y rollback deben aceptarse primero en un WordPress aislado o restaurable.
- La telemetría remota desatendida / ejecución de actualizaciones sin sesión WordPress y los backups completos de BD WordPress no están implementados. No presentarlos como disponibles.

## Operación de lanzamiento oficial
Workflow manual: `release-wordpress.yml` en rama `main`, publish=true, version=`1.7.17`. Disparo desde cuenta GitHub con permisos de administrador de acciones; el workflow es manual por política QA274.
Luego instalar incrementalmente por dominio y comprobar en SuperAdmin (no en los 8 de golpe sin respaldo).

**Conclusión exacta:** QA284 código + consola en producción: PASS. Publicación del ZIP de WordPress 1.7.17, despliegue inicial del agente y aceptación real remota: PENDIENTES. Las 8 instalaciones anteriores permanecen protegidas.