# Task 024: Diseño aprobado — base global (variables, Kadence, encabezado, pie)

## Estado
done

## Descripción
Primera de tres tasks que aplican el diseño aprobado por el cliente (Claude Design,
exportado a `tasks/diseno/`): esta deja lista la base que comparten todas las páginas
—variables CSS, paleta y tipografía de Kadence, encabezado, pie, botón flotante de
WhatsApp y páginas genéricas (Aviso de Privacidad, 404)—. La portada es la task-025 y
la ficha la task-026.

Cambio de alcance acordado con el desarrollador el 07-oct-2026: el diseño va **antes
del despliegue** (task-019), que se recorre.

## Dependencias
- task-016 (shortcodes, encabezado y pie), task-017 (404) y task-023 (Aviso de
  Privacidad y menú). Todas completadas.

## Contexto relevante
- Tech Spec 2.3 (tipografía), 10.7 (assets), 10.8 (diseño y maquetación), 10.1
  (nombrado BEM y `--dlr-*`).
- Diseño: `tasks/diseno/diseno-{Desktop,Tablet,Mobile}.html`, marcos de 1280, 834 y
  390 px. Son paquetes de Claude Design (HTML con recursos embebidos): para leer el
  marcado hay que desempacarlos (manifiesto `__bundler/manifest` en base64/gzip y
  plantilla `__bundler/template`). **Fuera de git** (decisión del desarrollador): se
  agrega `tasks/diseno/` a `.gitignore`.
- El diseño está hecho con estilos en línea: es la referencia visual, **no** se copia
  su marcado. Se traduce a las plantillas, BEM y variables existentes.

## Valores del diseño

| Uso | Valor | Destino |
|---|---|---|
| Acento (botones, íconos, enlaces activos) | `#076be3` (`oklch(0.55 0.2 258)`) | Kadence palette1 |
| Acento al pasar el cursor | `#141414` | palette2 |
| Texto principal y títulos | `#141414` | palette3 |
| Fondo de encabezado y pie | `#1d1d20` | palette4 |
| Texto secundario | `#5c5b57` | palette5 |
| Texto terciario ("MXN") | `#6f6e6a` (el diseño usa `#8a8984`: 3.5:1, no cumple AA; este da 5.1:1) | palette6 |
| Bordes | `#ebe9e4` | palette7 |
| Fondo del sitio y chips | `#f5f4f1` | palette8 |
| Superficie (tarjetas) | `#ffffff` | palette9 |
| Títulos del pie (CONTACTO…) | `#6ba5fb` | `--dlr-color-acento-claro` (fijo) |
| Texto del pie / secundario del pie | `#e4e3df` / `#a3a29e` | `--dlr-color-pie-texto*` (fijos) |
| Pastilla del menú al pasar el cursor | `#2e2e32` | `--dlr-color-oscuro-hover` (fijo) |
| WhatsApp flotante | `#128C7E` (el diseño usa `#25D366`: 1.98:1 con el ícono blanco, no cumple 3:1; decisión del desarrollador) | `--dlr-color-whatsapp` (fijo) |

- **Tipografía:** *Instrument Sans* 400/500/600 para todo (reemplaza a Inter, Tech Spec
  2.3). Títulos 600 con `letter-spacing` negativo (-0.03em en h1, -0.02em en precios).
  *JetBrains Mono* del archivo es solo de las etiquetas del lienzo de diseño: no se usa.
- **Radios:** 16px tarjetas, 14px contenedores (filtro, mapa), 10px botones, 8px
  campos, 6px chips, `999px` píldoras.
- **Sombras:** tarjeta al pasar el cursor `0 18px 40px -20px rgb(20 20 20 / 35%)`,
  flotante `0 10px 24px -8px rgb(0 0 0 / 45%)`, controles sobre imagen
  `0 2px 10px rgb(0 0 0 / 15%)`.
- **Márgenes laterales de página:** 56px desktop, 32px tablet, 16px móvil.

## Instrucciones

1. **`.gitignore`:** `tasks/diseno/` (ya agregado al crear la task, 07-oct-2026).

2. **Variables en `base.css` (`:root`)**, única lista de `--dlr-*`, agrupada por
   categoría con comentario: color, tipografía (escala `--dlr-texto-*`, pesos), espaciado,
   radios (`--dlr-radio-*`), sombras (`--dlr-sombra-*`), capas (`--dlr-capa-*` para los
   `z-index`), transiciones y layout. Los colores de la tabla que van a la paleta apuntan a
   `var(--global-paletteN, <hex>)`; los fijos se declaran con su hex.
   - Comentario al inicio del archivo con los breakpoints: **640px** (tablet) y
     **1024px** (desktop). CSS no admite variables en `@media`, por eso se escriben
     directo, siempre `min-width` (mobile first).
   - Regla para todos los CSS del tema: **ningún valor suelto** de color, `font-size`,
     sombra ni `z-index` en los componentes; todo con `var(--dlr-*)`. Variables propias de
     un componente se declaran en su bloque BEM, no en `:root`.
   - Revisar `catalogo.css`, `vehiculo.css`, `whatsapp.css` y `pagina-404.css`: pasar a
     variables los valores sueltos que existen hoy (≈20 `font-size`, sombras, `z-index`,
     el `#fff` de `vehiculo.css`). El diseño de cada pantalla se hace en 025 y 026; aquí
     solo se migra lo existente.

3. **Kadence (Customizer, sin código):**
   - Colors → paleta global con los 9 valores de la tabla. Fondo del sitio = palette8.
   - Typography → *Instrument Sans* en cuerpo y encabezados, con **"Load Google Fonts
     Locally"** activo. Si Kadence no la ofrece en su lista, detenerse y consultarlo
     (alternativa: alojar los `woff2` en el child theme con `@font-face`, licencia OFL).
   - Header Builder: fondo palette4, logo a la izquierda (altura 48/42/34 px en
     desktop/tablet/móvil), navegación a la derecha. **En móvil, sin hamburguesa:** los
     dos enlaces en línea con el elemento "Mobile Navigation" del Mobile Header, como en
     el diseño.
   - Footer Builder: fondo palette4; fila superior con 3 columnas (`[dlr_contacto]`,
     `[dlr_redes]`, `[dlr_mapa]`) y fila inferior con el copyright centrado.
   - **Logo:** `tasks/diseno/logo-transparente-fondo-oscuro.png` (del cliente, 07-oct-2026):
     PNG transparente de 2332 × 886 px y 495 KB, con letras blancas, **solo para fondo
     oscuro** (sobre fondo claro "AUTO", "MX" y la silueta desaparecen). Antes de subirlo,
     recortar el margen transparente (~45 px) y reducirlo a 144 px de alto (3× los 48 px
     del encabezado, ~400 px de ancho), en una copia dentro de `tasks/diseno/`; el original
     no se toca. Se sube en Customizer → Site Identity. Sin `mix-blend-mode` ni CSS especial.
   - **Anotar cada ajuste en "Cambios aplicados"** de esta task: la configuración de Kadence
     vive en la base de datos y se repite a mano en producción (agregarla a la lista de la
     task-019).

4. **Encabezado (CSS en `base.css`):** enlaces del menú como píldoras (padding
   10px 18px, radio 999px, color `#b5b4b0`); al pasar el cursor fondo
   `--dlr-color-oscuro-hover` y texto blanco; el elemento actual
   (`.current-menu-item`) con fondo palette8 y texto palette3. En móvil, 13px y peso 600
   en el actual, sin fondo. Área táctil mínima de 44px.

   | | Desktop (≥1024) | Tablet (640–1023) | Móvil (<640) |
   |---|---|---|---|
   | Padding del encabezado | 22px 56px | 18px 32px | 12px 16px |
   | Logo (alto) | 48px | 42px | 34px |
   | Menú: tamaño / separación | 15px / 8px | 14px / 6px | 13px / 2px |
   | Píldora (padding) | 10px 18px | 9px 16px | 12px 10–12px |

5. **Pie:**
   - Títulos de sección (`.dlr-contacto__titulo`, etc.) en mayúsculas, 12px, peso 600,
     `letter-spacing: 0.14em`, color `--dlr-color-acento-claro`.
   - Teléfono en peso 600 y blanco; horario en el secundario del pie.
   - Redes: cuadros de 46px, radio 12px, ícono blanco; Instagram con su degradado y
     Facebook `#1877F2`. **Plugin:** agregar a cada enlace de `[dlr_redes]` el modificador
     `dlr-redes__enlace--{red}` para poder darles color.
   - Mapa: alto 220px (200px móvil), radio 14px, `filter: grayscale(0.6)`. **Plugin:**
     `[dlr_mapa]` agrega el botón "Abrir en Maps ↗" (`dlr-mapa__abrir`, arriba a la
     izquierda) a `https://www.google.com/maps/search/?api=1&query={direccion}` con la
     dirección de Ajustes, `target="_blank" rel="noopener"`; si la dirección está vacía, no
     se imprime.
   - Layout: 1 columna (móvil), 2 columnas con el mapa a todo el ancho abajo (tablet),
     3 columnas `1fr 0.6fr 1.3fr` (desktop). Si las opciones de columnas de Kadence no
     permiten el arreglo de tablet, resolverlo con CSS sobre sus clases.
   - Línea de copyright: centrada, 14px (13px móvil), borde superior `#333337`, enlace del
     aviso subrayado.

   | | Desktop (≥1024) | Tablet (640–1023) | Móvil (<640) |
   |---|---|---|---|
   | Padding del pie | 64px 56px 32px | 56px 32px 28px | 44px 16px 96px (el inferior deja libre el flotante) |
   | Separación entre columnas | 48px | 40px 32px | 32px (apilado) |
   | Texto de contacto | 16px | 15px | 15px; teléfono 17px |
   | Alto del mapa | 220px | 220px | 200px |
   | Margen sobre el copyright | 56px | 44px | 36px |

   - **Horario en móvil:** el diseño lo parte en dos renglones ("Lun–Vie 9:00–20:00" /
     "Sáb 10:00–15:00"). El dato es un solo texto; `[dlr_contacto]` ya respeta saltos de
     línea (`nl2br`), así que basta capturarlo en dos renglones en Ajustes. Eso lo parte en
     todos los tamaños; si se quiere solo en móvil, consultarlo antes de tocar el plugin.

6. **Botón flotante de WhatsApp (`whatsapp.css`):** circular, 60px desktop / 56px
   tablet y móvil, fondo `--dlr-color-whatsapp`, ícono blanco relleno, sombra
   `--dlr-sombra-flotante`, escala 1.08 al pasar el cursor (sin animación con
   `prefers-reduced-motion`). Se mantiene `env(safe-area-inset-bottom)`.
   - El resto de botones de WhatsApp (variante ficha, 404) pasan a color acento azul
     con texto blanco (4.97:1, cumple AA), hover palette2. El diseño los muestra así.

7. **Páginas genéricas** (Aviso de Privacidad y cualquier página de WordPress) y
   **404:** fondo palette8, contenido en una tarjeta blanca (borde, radio 16px,
   padding 28/24/20 px), ancho de lectura ~760px, títulos con la escala nueva. La 404 de
   `/autos/*` conserva su texto y botones con los estilos nuevos.

8. **Tech Spec:** 2.3 (Instrument Sans, ya no sugerencia), 10.8 (paleta del cliente en
   lugar de la neutra, encabezado sin hamburguesa en móvil, botón flotante `#128C7E` y
   56/60px, logo solo sobre fondo oscuro, botón "Abrir en Maps" del mapa).
   README: decisión del verde de WhatsApp y logo solo sobre fondo oscuro.

9. **task-019:** agregar a sus pasos la configuración de Kadence de esta task y la subida
   del logo.

10. Verificar (desarrollador en navegador, a 375, 768 y 1280 px; agente con `curl`):
    - Encabezado, pie, botón flotante, Aviso de Privacidad y 404 contra el diseño.
    - Contraste: `#076be3`/blanco, textos del pie, "MXN"; foco visible en menú, redes,
      mapa y botones.
    - Sin desbordes horizontales en 375px. Fuentes servidas desde el propio sitio (sin
      peticiones a `fonts.googleapis.com`).
    - `grep` sin valores sueltos de color/`font-size`/sombra/`z-index` fuera de `:root`.

11. `docker compose run --rm composer lint` — cero errores.

12. Commit:
    ```
    git commit -m "style(tema): aplicar base del diseño aprobado en encabezado, pie y variables"
    ```

## Cambios aplicados durante la ejecución (07-oct-2026)

- **Orden de las hojas de estilo:** el CSS propio se imprimía **antes** que el de Kadence
  (el `functions.php` del hijo registra sus acciones primero, ambas en prioridad 10), así
  que Kadence ganaba en igualdad de especificidad. `dlr_encolar_assets()` pasa a
  prioridad 20.
- **Pesos de la fuente:** Kadence solo descarga los pesos de su configuración. El filtro
  `kadence_theme_google_fonts_array` (`dlr_pesos_fuente()` en `functions.php`) fija 400,
  500 y 600 para Instrument Sans; los títulos h1-h6 van en 600 en Kadence. Verificado: el
  CSS local de fuentes trae solo esos tres pesos y no hay llamadas a `fonts.googleapis.com`.
- **Script `scripts/kadence-diseno.php`** reemplaza a `kadence-paleta-neutra.php` (paso 9b
  de `setup-local.sh`): paleta, Instrument Sans, títulos en 600, logo sin el título del
  sitio (`logo_layout`) y encabezado móvil sin hamburguesa (`mobile-navigation` en lugar
  de `popup-toggle`). Solo actúa si no hay paleta o sigue la neutra (acento `#000000`).
- **Colores y medidas del encabezado y el pie en CSS**, no en el Customizer: leen la paleta
  de Kadence, así que el cliente sigue cambiando la marca desde el Customizer y en
  producción hay menos ajustes que repetir a mano. Pasos manuales en `README.md`.
- **Logo:** copia `tasks/diseno/logo-144.png` (407 × 144 px, 28 KB; recortada y
  reducida del PNG del cliente) subida en local como `custom_logo` (adjunto 177).
- **Variables:** se renombraron para que el nombre diga el uso: `--dlr-color-fondo` es ahora
  el fondo del sitio (palette8; antes era el blanco), `--dlr-color-superficie` el blanco de
  las tarjetas y `--dlr-color-sobre-acento` el texto sobre acento u oscuro. `--dlr-radio`
  se reemplazó por una escala (`--dlr-radio-chip` … `--dlr-radio-pildora`). Los pesos 700
  pasaron a `--dlr-peso-fuerte` (600). `catalogo.css`, `vehiculo.css`, `whatsapp.css` y
  `pagina-404.css` quedaron sin valores sueltos de color, tamaño de letra, sombra ni
  `z-index`.
- **Espacio para el flotante:** antes era `padding-bottom` en el `<body>`, que con el pie
  oscuro dejaba una franja clara debajo. Ahora es el padding inferior del copyright (96 px
  en móvil, como el diseño).
- **404:** el contenido va en `.dlr-404__tarjeta` (tarjeta blanca); se anula el margen de
  Kadence en `.error404 .content-area`.
- **"Abrir en Maps"** con `min-height` de 44 px (el diseño mide ~35 px) por la regla de
  área táctil del proyecto.
- **Verificación del agente:** portada, Aviso, ficha y 404 (`/autos/no-existe/` y
  `/no-existe/`) responden sin errores PHP; lint en cero; contrastes: menú 8.1:1, títulos
  del pie 6.73:1, botón 4.97:1, ícono de WhatsApp 4.14:1, foco sobre encabezado 3.38:1. El
  MCP de Playwright sigue sin Chrome: **la revisión visual a 375, 768 y 1280 px es del
  desarrollador.**
- **`og:image` de la portada = el logo** (efecto de subirlo, task-017): con letras blancas
  sobre transparente casi no se ve en las vistas previas de WhatsApp/Facebook. Decisión del
  desarrollador (07-oct-2026): **dejarlo así**.
- La revisión visual del desarrollador queda pendiente para hacerla junto con 025 y 026
  (el desarrollador pidió seguir adelante).
