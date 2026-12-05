# LIREP | QA269 — Aceptación diferencial de DGT Perú (2026-12-02)

## Resultado y procedencia

El usuario aportó evidencia visual del plugin **1.7.16-RC1** activo en WordPress `dgtperu.com`, con identificador público `12DC9FF2`, configuración en Ajustes > LIREP, shortcode `[lirep]` en Elementor, formulario incrustado de escritorio, vista móvil, QR y aviso institucional A4. Los ficheros descargados de QR/aviso fueron examinados en el mismo chat. Estos hallazgos son observaciones sobre DGT Perú, **no** una certificación de los otros siete sitios.

La página `https://dgtperu.com/libro-de-reclamaciones/` responde públicamente. El extractor HTML sin ejecución de JavaScript ve un enlace al Worker LIREP, mientras que las capturas de Elementor y móvil muestran el formulario integrado. **No atribuir esta diferencia a una regresión del shortcode sin una prueba de navegador específica**.

## Comparación exacta de paquetes archivados

Se compararon `lirep(5).zip` (1.7.9) y `LIREP-1.7.16-RC1-QA265-NO-INSTALAR.zip` (RC1). Ambos contienen los mismos 11 archivos. Son idénticos byte a byte los ocho archivos: `assets/css/lirep-embed.css`, `assets/css/lirep-onboarding.css`, `assets/js/lirep-embed.js`, `assets/js/lirep-material.js`, `assets/js/lirep-onboarding.js`, `assets/js/vendor/QR-LICENSE.md`, `assets/js/vendor/qrcodegen.min.js`, `includes/auto-publish-layout.php`.

Los cambios de `includes/onboarding.php` se limitan a añadir mensajes explícitos para nueve motivos de error y conservar `lirep_company_admin_email` a partir del email validado de la solicitud de incorporación; `lirep.php` cambia versión 1.7.9 -> 1.7.16-RC1; `readme.txt` actualiza metadatos y documentación. Esto **no prueba** por sí solo compatibilidad E2E.

## Matriz de aceptación — evidencia incremental

| Control | Evidencia | Conclusión |
|---|---|---|
| Instalación y activación del RC1 en DGT Perú | Captura de Ajustes > LIREP | PASS visual |
| Vinculación del mismo prefijo | Captura de Ajustes > LIREP | PASS visual |
| Incrustación con Elementor `[lirep]` | Captura del editor y formulario | PASS visual |
| Distribución móvil | Capturas de móvil del inicio y fin | PASS visual |
| Material QR y aviso PNG/PDF A4 | Capturas y artefactos aportados | PASS documental |
| Envío de reclamación real, Turnstile y constancia | No se realizó prueba nueva | NO CERTIFICADO EN QA269; conservar resultados QA anteriores |
| Panel administrativo externo y entregas | Evidencia QA anterior | Sin regresión demostrada; no repetir |
| Otros siete dominios | No se actualizan | SIN CERTIFICACIÓN RC1 |
| Política de privacidad de DGT Perú | Página pública contiene texto genérico WordPress | CORRECCIÓN DE CONTENIDO LEGAL POR EL PROPIETARIO DEL SITIO |

## Riesgo diferencial: información legal

La política publicada en `https://dgtperu.com/politica-privacidad/` contiene texto genérico («Texto sugerido»), no una declaración específica del tratamiento de datos del Libro de Reclamaciones por DIGITART. Requiere revisión y publicación del responsable del sitio. No alterar la página sin aprobación. No confundir este contenido con una falla del plugin.

## Decisión de lanzamiento

- **No reinstalar** ni sobrescribir DGT Perú; preservar el RC1 observado.
- **No desplegar** RC1 en los demás dominios por extrapolación.
- Mantener QA264 como cambio SQL ya aplicado, sin ejecutarlo nuevamente.
- No repetir 19 controles simulados QA266 ni los controles históricos aprobados.
- La aceptación de DGT Perú es visual/documental, no certificación completa de un lanzamiento comercial multisitio.
- Conservar RC1 como candidato hasta integrar su fuente en un repositorio versionado y concluir la revisión comercial correspondiente.

**Alcance:** documentación y reconciliación diferencial; sin cambios en producción.