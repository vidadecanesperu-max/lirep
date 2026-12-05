=== LIREP - Libro de Reclamaciones Virtual Peru ===
Contributors: vidadecanesperu-max
Tags: libro de reclamaciones, peru, reclamos, elementor, shortcode
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.7.20
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

LIREP incorpora un Libro de Reclamaciones externo en WordPress, Gutenberg y Elementor Free/Pro.

== Description ==
El plugin no almacena datos personales ni reclamaciones en WordPress. Se conecta al servicio LIREP mediante un iframe HTTPS. El identificador de empresa se administra en Ajustes > LIREP. Requiere una empresa activa en LIREP y una configuración de origen/dominio autorizada en el servicio.

== Installation ==
1. Subir el ZIP lirep.zip en Plugins > Añadir plugin > Subir plugin.
2. Activar y abrir Ajustes > LIREP.
3. Ingresar el identificador público de ocho caracteres asignado a la empresa.
4. Insertar [lirep] en una página, entrada, bloque Shortcode o widget Shortcode de Elementor.
5. Comprobar la apertura del formulario, Turnstile, registro y constancia con el servicio LIREP habilitado.

== Security ==
- Remote Manager QA286: vinculacion voluntaria, revocable por el cliente, credencial especifica por dominio en WordPress, nunca un usuario administrador compartido.
- El canal QA286 solo informa version y conexion; NO ejecuta escrituras remotas ni accede a la base de datos WordPress.

- No se almacenan secretos ni se expone una API de escritura en WordPress.
- El identificador no puede alterarse con atributos del shortcode.
- La URL de producción está fijada y el Worker QA es independiente.
- La vista QA solo está disponible para administradores.
- Los mensajes de redimensionado verifican el origen, la ventana y el identificador.
- Los scripts se cargan desde archivos locales, sin JavaScript inline.
- Las actualizaciones consultan GitHub Releases y exigen SHA-256 del asset publicado.
- En Ajustes > LIREP se pueden habilitar las actualizaciones automáticas de seguridad; las versiones oficiales deben estar marcadas [LIREP-SECURITY].
- Los controles de acceso, Turnstile, correo y retención de datos dependen del servicio LIREP, no de este plugin.

== Frequently Asked Questions ==
= ¿Necesito Elementor Pro? =
No. Utiliza el widget Shortcode en Elementor Free o Pro.

= ¿Puedo instalarlo en cualquier dominio? =
El ZIP se puede instalar en WordPress compatible, pero para recibir reclamaciones cada dominio y empresa deben estar habilitados en LIREP. Instalarlo no activa automáticamente un nuevo tenant.

= ¿Se actualiza automáticamente? =
La búsqueda de versiones utiliza GitHub Releases. Las actualizaciones normales se muestran en Plugins. Las automáticas de seguridad requieren activar la opción y publicar una versión oficial marcada [LIREP-SECURITY], con asset lirep.zip y digest SHA-256.

== Release notes ==

= 1.7.20 =
* Enlaces institucionales del plugin y del desarrollador corregidos. Fuente de actualizaciones oficiales sin cambios.

= 1.7.19 =
* Soporte remoto opcional desde la pantalla de activación verificada; código temporal y consentimiento explícito.
* Sin cambios al motor de reclamaciones ni al backend.
= 1.7.17 =
* QA284: puente remoto con sesión administrativa de WordPress, respaldo privado y reversión por dominio, control de actualizaciones oficiales SHA-256.
* La consola central genera QR y avisos sin servicios externos.
* Administración WordPress remota autorizada por dominio; requiere respaldo antes de actualizar.

= 1.7.16 =
* Base segura 1.7.9 con funciones QR y página oficial intactas.
* Mensajes de error de onboarding de 1.7.15 y correo de contacto persistente.
* Compatible con WordPress y Elementor; conserva mejoras del RC1 aprobado en CI.

== Changelog ==
= 1.7.9 =
* Al confirmar el enlace del correo, el panel de WordPress sincroniza automáticamente la activación al abrirse o recuperar el foco.
* Elimina la necesidad del botón manual «Comprobar estado» para finalizar la activación.
* Mantiene el botón como alternativa, sin reenviar correos ni crear empresas duplicadas.

= 1.7.5 =
* «Abrir formulario» dirige a la página de WordPress de cada dominio.
* Formulario público sin navegación lateral tanto en Worker como en WordPress.
* La navegación administrativa y las reclamaciones permanecen intactas.

= 1.7.4 =
* Elimina el antiguo panel superior de configuración: Ajustes > LIREP muestra exclusivamente activación, empresa y publicación.
* Cabecera del panel utiliza la versión real del plugin; sin textos de versiones anteriores.
* Mantiene el formulario público sin navegación lateral y no modifica la navegación administrativa de expedientes.

= 1.7.3 =
* Formulario público sin menú lateral ni menú sándwich; ancho completo en escritorio y móviles.
* La navegación administrativa conserva sus opciones y funcionamiento.
* Elimina los elementos de navegación en el HTML del shortcode en lugar de ocultarlos con CSS.

= 1.7.2 =
* Menú lateral por secciones en el contenido público, compatible con Gutenberg y Elementor.
* Menú sándwich accesible en móviles, con navegación dentro del formulario sin recargar ni perder datos.
* Estados técnicos y servicios internos ocultos a consumidores.


= 1.7.1 =
* Mantiene los ajustes 1.5.0 y la separación producción/QA.
* Assets externos compatibles con políticas CSP que bloquean JavaScript inline.
* Soporte de Elementor dinámico y Gutenberg por shortcode.
* Verificación de origen y tenant en la altura automática.
* Actualizaciones oficiales desde GitHub Releases con comprobación SHA-256 y opt-in de seguridad.
* Enlace accesible al formulario externo como alternativa al iframe.

== Registro autogestionado (1.7.1) ==
En Ajustes > LIREP el administrador de WordPress registra la empresa, verifica su correo y dominio y recibe un identificador automático. El servicio debe habilitar la API de onboarding en Cloudflare y Supabase antes de usar este flujo. Nunca se solicitan claves de Supabase al usuario.
