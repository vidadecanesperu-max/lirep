# LIREP WordPress | QA279 — Distribución controlada (2026-12-03)

## Versión oficialmente aprobada
- GitHub Release: https://github.com/vidadecanesperu-max/lirep/releases/tag/lirep-wp-v1.7.16
- Versión: **1.7.16**, archivo oficial `lirep.zip`
- SHA256 del ZIP oficial observado en log: `f3dd84c67a67bbe8eff954e510ed900b89173014594b78f30ccfba500cf6d20f`.
- Acceso a las reclamaciones, respuesta administrativa y Worker **no** se modificaron en este lote.

## Evidencia de instalación, a nivel de dominio

| Dominio | Versión observada | Evidencia | Alcance de aceptación |
|---|---|---|---|
| dgtperu.com | **1.7.16** | Capturas de actualización WordPress, configuración vinculada con prefijo 12DC9FF2, formulario público y QR; consulta de plugin en vivo | Actualización y presentación pública favorables |
| elcentrodelascrucetas.com | **1.7.16** | Instalado mediante conector WordPress ZIP oficial; segunda consulta plugin activa 1.7.16, página WordPress publicada y captura aportada de formulario integrado | Actualización y presentación de escritorio favorables |
| equbo.com.pe | **1.7.16** | Instalada desde ZIP oficial vía conector WordPress, confirmada segunda consulta de plugin en vivo, **activo**, sin actualización pendiente | **Solo instalación**; página pública sigue usando formulario previo, no se ha cambiado |
| 360insol.com | **1.7.9** en snapshot Jetpack de 2026-11-28 | Consulta WordPress no pudo acceder al sitio en vivo: `parse_error -32710`; estado posiblemente desactualizado | No actualizar mediante conexión no verificable |
| vidadecanes.pe | Versión WordPress no determinada | Jetpack desconectado; evidencia visual previa del acceso administrativo ya corregido | No afirmar distribución del plugin |
| energesmoto.com, punkayenglish.com, www.casahermasiepaget.com | No verificado | No hay sitio WordPress conectado con autorización de edición en la cuenta consultada | Sin cambios |

## Precauciones y reversión

1. **EQUBO:** el formulario público previo es distinto del nuevo plugin LIREP. Mantener el formulario y cualquier expediente histórico de ese sistema. No reemplazar la página sin aceptación expresa del flujo legal/comercial correspondiente.
2. La copia Jetpack Backup no está disponible (`no_site_found`) para EQUBO, DGT Perú y El Centro de Las Crucetas, y **no se declaró que existía una copia completa de WordPress**. El código de plugin 1.7.5/1.7.9 se conserva por etiquetas históricas de GitHub; esto no equivale a un respaldo de base de datos.
3. La actualización de EQUBO cambió únicamente el directorio de archivos del plugin `lirep/` mediante sustitución controlada; no solicitó migración de WordPress ni alteración de páginas.
4. No habilitar actualizaciones automáticas de plugins sin una aceptación por sitio.
5. Seguir por dominio solo después de obtener acceso verificable y evaluar la reversión. Los dominios no presentes en el conector deben permanecer intactos.
6. Conservados QA264 y QA277 como certificados: no ejecutar de nuevo migraciones SQL ni pruebas sin motivo.

**Estado QA279:** tres instalaciones verificadas en 1.7.16; dos con evidencia visual de formulario integrado; EQUBO actualizado pero flujo público heredado sin modificar. Resto pendiente de verificación específica.
