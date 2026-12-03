# LIREP | QA280 — Distribución por dominio (03-12-2026)

## Lote certificado que no debe repetirse
- `dgtperu.com` — LIREP 1.7.16 activo, formulario público y QR comprobados mediante capturas; prefijo `12DC9FF2`.
- `elcentrodelascrucetas.com` — LIREP 1.7.16 activo, formulario público comprobado mediante captura.
- `equbo.com.pe` — LIREP 1.7.16 activo, formulario público WordPress/Elementor y QR visibles en capturas; prefijo `B3B92B13`.

## Estado de dominios restantes
| Dominio | Última evidencia disponible | Restricción |
|---|---|---|
| `360insol.com` | Inventario LIREP 1.7.9 **sincronizado 2026-11-28 18:09 UTC**, no es lectura en vivo. `wpcom_plugin_list` devolvió XML-RPC `parse_error [-32710]`. | No actualizar por conector mientras no se pueda verificar versión activa y reversión. |
| `vidadecanes.pe` | Jetpack plugin list solo devuelve snapshot de 2026-05-19 sin LIREP. Acceso a configuración general sí funciona. El sitio publica `/libro-de-reclamaciones-virtual/` con formulario preexistente distinto. | No inferir ausencia/versión del plugin; no alterar página anterior ni historial. |
| `energesmoto.com` | Sin permiso de acceso en cuenta WordPress conectada. | No instalar sin control de instalación original. |
| `punkayenglish.com` | Sin permiso de acceso en cuenta WordPress conectada. | No instalar sin control de instalación original. |
| `www.casahermasiepaget.com` | Sin permiso de acceso en cuenta WordPress conectada. | No instalar sin control de instalación original. |

## Paquete oficial y reversión
- Distribución oficial: https://github.com/vidadecanesperu-max/lirep/releases/tag/lirep-wp-v1.7.16
- Archivo: `lirep.zip`; SHA-256: `f3dd84c67a67bbe8eff954e510ed900b89173014594b78f30ccfba500cf6d20f`.
- Versiones anteriores conservadas en GitHub como tags `lirep-wp-v1.7.9` y `lirep-wp-v1.7.5`. Esto **solo respalda código**, no base de datos ni opciones del WordPress.
- **Operación en cada sitio restante:** verificar versión actual y vinculación LIREP; guardar copia del directorio `wp-content/plugins/lirep/` y un respaldo recuperable de base de datos/opciones; instalar ZIP oficial sobre la carpeta existente sin eliminar ni desactivar el plugin; verificar versión, identificador de empresa, URL QR y formulario público; ante anomalía restaurar solo ese sitio y no realizar pruebas de reclamación real.
- No confundir el panel de `lirep.360insol.com` (Cloudflare) con la versión del plugin WordPress de cada dominio.
- No habilitar actualizaciones automáticas, no generar ni retransmitir reclamaciones ni ejecutar migraciones Supabase.
- Mantener los tres sitios aprobados intactos.

## Resultado
**QA280: consolidación y diagnóstico diferencial completos.** No se han modificado los cinco sitios restantes. La lista de plugins de `360insol.com` no es en vivo y no prueba que siga instalada 1.7.9. Se requiere inspección en WordPress de ese dominio para autorizar la siguiente sustitución segura.
## QA281 — Evidencia visual posterior (03-12-2026)

**Esta sección actualiza y prevalece sobre el estado anterior de los dos dominios siguientes; los datos Jetpack del apartado previo estaban desactualizados.** El usuario aportó capturas originales de administración de WordPress y de la página pública.

| Dominio | Versión visualizada | Vinculación observada | Página pública | Aceptación |
|---|---|---|---|---|
| `360insol.com` | **1.7.16 Activo** | Prefijo `A0AF80BB`; dominio `360insol.com` | `https://360insol.com/libro-de-reclamaciones/`: formulario incrustado, datos `360 INSOL`, campos de identificación visibles | **PASS visual** |
| `vidadecanes.pe` | **1.7.16 Activo** | Prefijo `VIDACANE`; dominio `vidadecanes.pe` | `https://vidadecanes.pe/libro-de-reclamaciones/`: formulario incrustado, datos `Vida de Canes ECO`, campos de identificación visibles | **PASS visual** |

Resultado consolidado: **5 dominios** con LIREP 1.7.16 activo y evidencia de presentación pública: DGT Perú, El Centro de Las Crucetas, EQUBO, 360 InSol y Vida de Canes. Esta evidencia no demuestra procesamiento de una nueva reclamación ni envío de respuestas y **no obliga a repetir ese QA**. No afirmar que `/libro-de-reclamaciones-virtual/` o alguna página heredada haya sido eliminada: el usuario mostró la página correcta `/libro-de-reclamaciones/`.

Los restantes `energesmoto.com`, `punkayenglish.com` y `www.casahermasiepaget.com` no se han actualizado ni verificado aquí. La conciliación documental no modifica plugins ni bases de datos.

## QA282 — Cierre visual de distribución 8/8 (2026-12-03)

**Evidencia:** seis capturas aportadas por el usuario, dos por cada dominio pendiente: panel WordPress Ajustes > LIREP mostrando versión `1.7.16`, estado Activo, prefijo, dominio y QR institucional, más página pública de reclamaciones mostrando formulario integrado con empresa correcta.

| Dominio | Prefijo visible | URL del formulario público mostrada | Resultado |
|---|---|---|---|
| `www.casahermasiepaget.com` | `B3556EC5` | `https://casahermasiepaget.com/libro-de-reclamaciones/` (vista en navegador sin `www`) | **PASS visual** |
| `energesmoto.com` | `9DC4C4F0` | `https://energesmoto.com/libro-de-reclamaciones/` | **PASS visual** |
| `punkayenglish.com` | `E6470441` | `https://punkayenglish.com/libro-de-reclamaciones/` | **PASS visual** |

**Consolidación:** 8/8 sitios con LIREP WordPress **1.7.16 ACTIVO** y evidencia visual del formulario público:
1. `dgtperu.com` — `12DC9FF2`
2. `elcentrodelascrucetas.com` — identificador conservado, no extraído de captura
3. `equbo.com.pe` — `B3B92B13`
4. `360insol.com` — `A0AF80BB`
5. `vidadecanes.pe` — `VIDACANE`
6. `www.casahermasiepaget.com` — `B3556EC5`
7. `energesmoto.com` — `9DC4C4F0`
8. `punkayenglish.com` — `E6470441`

**Alcance preciso:** QA282 certifica distribución/versionado, vinculación visible, formulario y QR/aviso visibles en WordPress. No certifica aquí envíos reales nuevos, entrega de correos oficiales, CAPTCHA ni ciclo completo de reclamación. Se preserva evidencia QA anterior y no se repiten pruebas aprobadas.

**Decisión:** CIERRE VISUAL DE DISTRIBUCIÓN 8/8 — PASS. No se realizaron modificaciones de código, WordPress, Worker, Supabase, archivos QR, reclamaciones ni páginas al redactar esta acta. Los apartados anteriores sobre «pendientes» quedan históricamente superados por QA281 y QA282.
