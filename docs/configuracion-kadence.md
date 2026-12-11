# Configuración de Kadence (paleta, tipografía, encabezado y pie)

Lo que no vive en el código: se captura en el Customizer de Kadence. En local lo aplica `make setup`; en producción se hace a mano con estos valores.

## Paleta y tipografía

Los colores de marca se configuran en **Apariencia → Personalizar → Colors** (paleta
global de Kadence), no en código. El CSS propio (`themes/dlr-kadence-child/assets/css/base.css`)
lee esas ranuras mediante variables `--dlr-*`, con un valor de respaldo. Valores del
diseño aprobado (task-024):

| Ranura Kadence | Uso | Variable `--dlr-*` | Valor |
|---|---|---|---|
| Palette 1 | Acento (botones, íconos, página actual) | `--dlr-color-acento` | `#076BE3` |
| Palette 2 | Acento hover | `--dlr-color-acento-hover` | `#141414` |
| Palette 3 | Texto principal y títulos | `--dlr-color-texto` | `#141414` |
| Palette 4 | Fondo del encabezado y el pie | `--dlr-color-oscuro` | `#1D1D20` |
| Palette 5 | Texto secundario | `--dlr-color-texto-secundario` | `#5C5B57` |
| Palette 6 | Texto terciario ("MXN") | `--dlr-color-texto-terciario` | `#6F6E6A` |
| Palette 7 | Bordes | `--dlr-color-borde` | `#EBE9E4` |
| Palette 8 | Fondo del sitio y de chips | `--dlr-color-fondo` | `#F5F4F1` |
| Palette 9 | Superficie (tarjetas) y texto sobre acento | `--dlr-color-superficie` | `#FFFFFF` |

Los colores que no son de marca (títulos del pie `#6BA5FB`, verde de WhatsApp `#128C7E`,
Facebook, degradado de Instagram) son variables fijas en `base.css`. Ahí también están la
escala tipográfica, radios, sombras y capas: **ningún componente usa valores sueltos**.

Tipografía: **Instrument Sans** en Personalizar → General → Typography (cuerpo; los
encabezados heredan la familia y van en peso 600), con **"Load Google Fonts Locally"**
activo en Personalizar → General → Performance. Se sirve desde `wp-content/fonts/`, sin
llamadas a Google. Los pesos 400, 500 y 600 los fija `functions.php`
(`dlr_pesos_fuente()`); en el Customizer basta con elegir la familia.

En local, `setup-local.sh` aplica esta configuración con `scripts/kadence-diseno.php`
si Kadence no tiene paleta o conserva la neutra provisional (acento `#000000`). En
producción se captura a mano en el Customizer con los valores de esta tabla.

## Encabezado y pie (Kadence)

Los datos (WhatsApp, contacto, redes, mapa) se capturan en **Ajustes → Ajustes de la
agencia**; el pie solo coloca los shortcodes. El elemento HTML de Kadence 1.5.2 **sí
procesa shortcodes**.

**Encabezado:** el de Kadence: logo a la izquierda y la navegación a
la derecha con el menú "Principal" ("Inicio" y "Aviso de Privacidad"). Sin menú asignado,
Kadence lista todas las páginas publicadas (alfabéticamente). No lleva botón de WhatsApp
porque ya está el flotante. Si se quisiera, existe
`[dlr_whatsapp_boton variante="header"]` para un elemento HTML del Header Builder (con
**Link Style: No Underline**, o Kadence subraya el botón).

En producción:

0. **Logo:** Personalizar → Header → Logo: subir `tasks/diseno/logo-144.png`
   (PNG transparente con letras blancas: **solo sobre fondo oscuro**; está fuera de git) y
   en **Logo Layout** dejar solo el logo (sin el título del sitio). El tamaño lo fija el CSS.
   **Header → Mobile Header** (vista de tablet/móvil del Header Builder): quitar el
   **Toggle Button** y poner **Mobile Navigation** a la derecha del logo (menú en línea,
   sin hamburguesa). Los colores y medidas del encabezado y el pie están en el CSS.
0. **Apariencia → Menús:** crear el menú "Principal" con las páginas "Inicio" y "Aviso de
   Privacidad" (en ese orden, desde la caja **Páginas**, no como enlace personalizado) y
   asignarlo a **Primary** y **Mobile**.

En **Apariencia → Personalizar**:

1. **Footer → Footer Builder:** fila media (3 columnas) con **Widget 1**, **Widget 2** y
   **Widget 3**; fila inferior con **HTML**.
2. **Widgets** (Apariencia → Widgets), un bloque **Shortcode** en cada área:
   - Footer 1: `[dlr_contacto titulo="Contacto"]`
   - Footer 2: `[dlr_redes titulo="Síguenos"]`
   - Footer 3: `[dlr_mapa titulo="Ubicación"]`
3. **Footer → HTML:**
   `{copyright} {year} {site-title}[dlr_aviso_privacidad]` (sin espacio antes del
   shortcode: él pone " · " y el enlace a la página asignada en Ajustes → Privacidad).

El título va como atributo del shortcode (no como título del widget) para que no quede un
encabezado suelto cuando el dato está vacío. El botón flotante de WhatsApp no se configura:
lo agrega el child theme en todas las páginas.

En local, el logo se sube a mano (o con `wp media import` montando `tasks/diseno/`) y el
encabezado móvil lo configura `scripts/kadence-diseno.php`. El resto lo aplica
`scripts/kadence-encabezado-pie.php`:
el menú solo si el encabezado no tiene menú asignado, y el pie solo si su HTML no se ha
guardado.

## Versiones probadas

| Componente | Versión |
|---|---|
| WordPress (local, imagen `wordpress:6.8-php8.2-apache`) | 6.8.3 |
| Kadence | 1.5.2 |
| Meta Box | 5.15.1 |
