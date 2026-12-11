# Task 016: Shortcodes, encabezado, pie de página y botón flotante

## Estado
done

## Descripción
Crear los cuatro shortcodes del plugin (`[dlr_contacto]`, `[dlr_redes]`, `[dlr_mapa]`,
`[dlr_whatsapp_boton]`), el botón flotante de WhatsApp presente en todo el sitio, y
configurar el encabezado y el pie de página con el Header/Footer Builder de Kadence.

> **Nota de planeación para el avance del 02 de octubre:** el cliente todavía no ha
> entregado sus redes sociales ni el enlace del mapa (Tech Spec 13-4). Para el avance
> basta el encabezado (logo + botón de WhatsApp), el botón flotante y `[dlr_contacto]`
> en el pie. `[dlr_redes]` y `[dlr_mapa]` pueden quedar implementados pero sin datos:
> por diseño no renderizan nada cuando el dato está vacío, así que no se ve un hueco.

## Dependencias
- task-009 (los ajustes de la agencia alimentan todos los shortcodes)
- task-011 (base del child theme y `whatsapp.css`)

## Contexto relevante
- Tech Spec, sección 3.2 (`class-shortcodes.php` y `template-parts/global/whatsapp-flotante.php`)
- Tech Spec, sección 10.8, viñetas "Encabezado", "Botón flotante de WhatsApp" y "Pie"
- Tech Spec, sección 6.3 (contrato de los enlaces de WhatsApp)
- Tech Spec, sección 7.4, viñeta "Iframe del mapa" (validación y atributos obligatorios)
- Tech Spec, sección 5.4 (claves de `dlr_ajustes`; red vacía = red inactiva)
- PRD, requerimientos 4, 6, 18, 19, 20, 21 y 22

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-shortcodes.php` con la clase
   `DLR_Shortcodes`. Todos los shortcodes **devuelven** el HTML (`return`), nunca lo
   imprimen con `echo`, y escapan toda la salida (Tech Spec 7.4).

2. **`[dlr_contacto]`** (PRD 19): dirección, teléfono y horario desde `dlr_ajuste()`.
   - El teléfono como enlace `tel:` con los dígitos limpios.
   - **Cada dato vacío se omite**; si los tres están vacíos, el shortcode devuelve
     string vacío (Tech Spec 10.3).

3. **`[dlr_redes]`** (PRD 20): enlaces a Instagram, Facebook, TikTok y YouTube.
   - **Solo se renderizan las redes que tengan URL**; vacío = red inactiva
     (Tech Spec 5.4). Si ninguna tiene URL, devolver string vacío.
   - Cada enlace con `target="_blank" rel="noopener"`, `aria-label` con el nombre de
     la red e iconos SVG inline (sin librerías de iconos — Tech Spec 11.3).

4. **`[dlr_mapa]`** (PRD 21): iframe de Google Maps.
   - **Solo se renderiza si `mapa_embed_url` empieza con
     `https://www.google.com/maps/embed?`** (Tech Spec 7.4). Si no, devolver string
     vacío — nunca imprimir una URL arbitraria en un iframe.
   - Imprimir la URL con `esc_url()`.
   - Atributos obligatorios (Tech Spec 7.4):
     `loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Ubicación de la agencia"`
   - Contenedor con proporción fija para que no salte la maquetación.

5. **`[dlr_whatsapp_boton variante="header|flotante|ficha"]`**:
   - Atributo `variante` con valor por defecto `header`, saneado contra una lista
     blanca de los tres valores.
   - El `href` sale de `dlr_whatsapp_url( dlr_ajuste( 'mensaje_generico' ) )` para las
     variantes `header` y `flotante` (Tech Spec 6.3, tabla).
   - `target="_blank" rel="noopener"`.
   - **Si el número está vacío, devolver string vacío** (Tech Spec 6.3).
   - Clase BEM según la variante: `.dlr-whatsapp--header`, `.dlr-whatsapp--flotante`.

6. **Crear `themes/dlr-kadence-child/template-parts/global/whatsapp-flotante.php`** y
   engancharlo a `wp_footer` desde `functions.php` (Tech Spec 10.8):
   - Esquina inferior derecha, **56 × 56 px**
   - `aria-label="Contactar por WhatsApp"`
   - Respetar `env(safe-area-inset-bottom)` para que no quede debajo de la barra del
     navegador móvil
   - **Ocultarlo en la ficha de vehículo en móvil**, donde el CTA de WhatsApp ya es
     una barra fija inferior (Tech Spec 10.8, viñeta "Ficha"). Usar
     `is_singular('vehiculo')` más una media query, o una clase en el `<body>`.
   - No renderizar nada si el número de WhatsApp está vacío.

7. **Completar `assets/css/whatsapp.css`** con las tres variantes del botón
   (encabezado, flotante, barra fija de la ficha). Contraste AA y foco visible.

8. **Configurar el encabezado en Kadence** (Apariencia → Personalizar → Header,
   Tech Spec 10.8):
   - Logo a la izquierda (mientras el cliente no entregue el suyo, el nombre del sitio
     como texto)
   - A la derecha, un elemento HTML con `[dlr_whatsapp_boton variante="header"]`
   - **Si el elemento HTML de Kadence no procesa shortcodes** en la versión instalada,
     usar un botón de Kadence con el enlace generado y **documentarlo en el `README.md`**
     (Tech Spec 10.8 lo indica explícitamente), anotando que ese enlace hay que
     actualizarlo a mano si cambia el número.

9. **Configurar el pie en Kadence** (Apariencia → Personalizar → Footer,
   Tech Spec 10.8 y PRD 6): widgets HTML con
   - `[dlr_contacto]`
   - `[dlr_redes]`
   - `[dlr_mapa]`
   - Un enlace visible al **Aviso de Privacidad** (la página creada en task-002). PRD 22.

10. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

11. Verificar manualmente:
    - Los cuatro shortcodes renderizan en el pie con datos capturados en Ajustes.
    - Vaciar una red social → su enlace desaparece, sin hueco ni icono roto.
    - Vaciar todas las redes → la sección completa desaparece.
    - Poner en `mapa_embed_url` una URL que no sea de `google.com/maps/embed` → el
      iframe **no** se renderiza.
    - Vaciar el número de WhatsApp → desaparecen el botón del encabezado, el flotante
      y el de la ficha; el sitio no se rompe.
    - El botón flotante se ve en la portada y en el aviso de privacidad, y **no** se ve
      en la ficha en móvil (donde está la barra fija).
    - El enlace al Aviso de Privacidad está visible en el pie de todas las páginas.
    - Probar en 375 px y 1280 px: el flotante no tapa el contenido ni la barra de la ficha.
    - Tabular con el teclado: todos los botones de WhatsApp son alcanzables y con foco visible.

12. Correr `docker compose run --rm composer lint` — cero errores.

13. Commit:
    ```
    git commit -m "feat: agregar shortcodes de contacto, redes y mapa, y botón flotante de WhatsApp"
    ```

## Criterio de aceptación
- Los cuatro shortcodes funcionan y omiten silenciosamente los datos vacíos.
- El iframe del mapa solo acepta URLs del dominio de embed de Google.
- El botón flotante existe en todo el sitio y se oculta en la ficha en móvil.
- El pie muestra contacto, redes activas, mapa y el enlace al Aviso de Privacidad.
- PHPCS sin errores.

## Cambios aplicados durante la ejecución (30-sep-2026)
- **El elemento HTML de Kadence 1.5.2 sí procesa shortcodes** (`do_shortcode` en
  `header_html()`/`mobile_html()`): no hizo falta el botón de Kadence con enlace fijo.
- **Configuración de Kadence por script** (`scripts/kadence-encabezado-pie.php`, paso 9c de
  `setup-local.sh`, solo si el HTML del encabezado está vacío). Pasos manuales para
  producción en `docs/configuracion-kadence.md`. Se quitó el menú (el sitio no tiene
  navegación) en escritorio y móvil.
- **Link Style "No Underline"** en los HTML del encabezado: la regla de Kadence
  `.inner-link-style-normal a:not(.button)` es más específica que `.dlr-whatsapp` y
  subrayaba el botón.
- **Atributo opcional `titulo=""`** en `[dlr_contacto]`, `[dlr_redes]` y `[dlr_mapa]`: el
  título solo se imprime si hay contenido, así un widget sin datos no deja un encabezado
  suelto. Los widgets usan un bloque Shortcode sin título propio.
- **Un solo marcado para los tres botones:** la ficha y el flotante usan
  `[dlr_whatsapp_boton]`. La variante `ficha` lleva el mensaje del vehículo (Tech Spec 6.3)
  cuando está en `/autos/*`; en otro lugar, el genérico. Todos los `href` de WhatsApp se
  imprimen con `esc_attr()` por el `%0A` (ver DEVNOTES, task-014).
- **Iconos en el plugin:** `dlr_icono_svg()` en `helpers.php` (WhatsApp propio; Instagram,
  Facebook y YouTube de Feather Icons, MIT; TikTok propio). Se eliminó
  `template-parts/global/icono-whatsapp.php` de task-014: los shortcodes no deben
  depender del tema.
- **Estilos del pie en `base.css`** (se carga en todo el sitio); el spec 3.2 no prevé
  otra hoja. El `<body>` recibe `padding-bottom` cuando existe el flotante, para que no
  tape el final del pie.
- `[dlr_mapa]` vuelve a validar el prefijo de embed al imprimir, aunque Ajustes ya lo
  valida al guardar (probado con una URL mala escrita directo en la BD).
- Pendiente de contenido: una columna del pie queda vacía si su dato está vacío
  (el widget de Kadence sigue ocupando su lugar).
- **Encabezado sin botón de WhatsApp (decisión del desarrollador, 30-sep-2026):** tras
  revisarlo, se regresó el encabezado de Kadence a su estado original (logo + navegación
  "Inicio" / "Aviso de Privacidad"); el flotante basta. Se actualizaron Tech Spec 10.8,
  `README.md` y el script (ahora solo configura el pie). La variante `header` del
  shortcode y sus estilos se conservan por si se retoma.
