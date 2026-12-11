# Task 026: Diseño aprobado — ficha del vehículo

## Estado
done

## Descripción
Aplicar el diseño aprobado a la ficha `/autos/{slug}/`: nuevo orden y layout en
desktop, tablet y móvil, galería, tarjeta de precio con WhatsApp, especificaciones con
íconos, descripción y equipamiento. Se elimina la barra fija de WhatsApp en móvil.

## Dependencias
- task-024 (base global) y task-025 (íconos en `dlr_icono_svg()` y
  `dlr_formato_precio( $n, false )`).

## Contexto relevante
- Tech Spec 10.8 (ficha y galería), 5.3 y 10.3 (campos y formatos).
- Diseño: marcos "Detalle" de `tasks/diseno/` (4b desktop 1280, 5b tablet 834, 5d móvil
  390). Ver task-024 para cómo leerlos y la tabla de valores.
- **Convención:** los valores escritos como `a/b/c` son desktop (≥1024px) / tablet
  (640–1023px) / móvil (<640px). Si se da uno solo, aplica a los tres.

## Decisiones del desarrollador (07-oct-2026)
- **WhatsApp en móvil como el diseño:** botón dentro de la tarjeta del precio y el
  botón flotante visible también en la ficha. Se quita la barra fija inferior y la
  regla que ocultaba el flotante en la ficha (difiere del Tech Spec 10.8 actual, que se
  actualiza).
- **Orden del diseño:** galería; tarjeta con título, chips, precio y WhatsApp;
  especificaciones; descripción; equipamiento.

## Instrucciones

1. **Plantilla (`single-vehiculo.php`):** reorganizar en BEM sin cambiar qué datos se
   leen ni cómo (siempre `get_post_meta()`):
   - `.dlr-vehiculo__volver`: píldora blanca con borde, flecha izquierda, 14px; hover
     fondo palette3 y texto blanco. Mantiene `data-dlr-volver`.
   - `.dlr-vehiculo__principal`: galería (`galeria.php`) + `.dlr-vehiculo__lateral` con
     la tarjeta de resumen y la de especificaciones.
   - Tarjeta de resumen (`.dlr-vehiculo__resumen`): `<h1>` (marca, modelo, versión;
     34/30/26 px, peso 600, `line-height` 1.05), chips de año y kilometraje (como en la
     tarjeta), bloque de precio (etiqueta "PRECIO" 12px mayúsculas con ícono etiqueta en
     acento, monto 36/32/30 px + "MXN" en palette6) y el botón de WhatsApp
     (`cta-whatsapp.php`) a todo el ancho.
   - Después, a todo el ancho: descripción y equipamiento, cada uno en tarjeta blanca
     (radio 16px, padding 28×32 / 24×28 / 20 px).
   - Campos vacíos: no se imprime su chip, fila ni sección (como hoy).

2. **Layout:**
   - Desktop (≥1024): `grid-template-columns: minmax(0,1.7fr) minmax(0,1fr)`, galería a
     la izquierda y lateral a la derecha, `align-items: start`, gap 24px.
   - Tablet (640–1023): galería a todo el ancho; debajo resumen y especificaciones en 2
     columnas iguales, gap 20px.
   - Móvil: todo apilado, gap 16px.
   - Ancho máximo del contenedor 1280px con los márgenes de página de la task-024 (se
     quita `--dlr-ancho-ficha: 1040px`).

3. **Galería (`vehiculo.css`; `galeria.js` solo si hace falta):** sin cambiar su
   funcionamiento (scroll-snap, flechas, teclado, táctil, contador).
   - Imagen principal con radio 16px (14px móvil) y proporción 4:3 desktop y móvil,
     16:10 tablet, `object-fit: cover`.
   - Flechas circulares blancas de 44px con sombra (`rgb(255 255 255 / 92%)` en móvil),
     a 16px del borde (10px móvil).
   - Contador abajo a la derecha: píldora `rgb(20 20 20 / 75%)`, texto blanco 13px
     peso 600.
   - Miniaturas de 120/104/76 px, 4:3, radio 10px (8px móvil), opacidad 0.45 salvo la
     activa (1); transición de opacidad.

4. **Especificaciones (`especificaciones.php`):** tarjeta blanca con título 17px y filas
   con borde inferior: a la izquierda un cuadro de 34px (30px tablet/móvil) fondo
   palette8 con el ícono del campo en acento + etiqueta en secundario; a la derecha el
   valor en peso 600 alineado a la derecha. Íconos: año → calendario, kilometraje →
   velocímetro, precio → etiqueta, color → gota, transmisión, combustible.

5. **Equipamiento:** cuadrícula 3/2/1 columnas, cada elemento con fondo palette8, radio
   10px, padding 14×16 px y círculo acento de 22px con palomita blanca. Se mantiene
   `<ul>`/`<li>`.

6. **Descripción:** 16px (15px tablet/móvil), `line-height` 1.65, color `#3d3c39`
   (variable `--dlr-color-texto-cuerpo`), ancho máximo 760px; los `<strong>` del
   contenido en palette3 peso 600.

7. **WhatsApp:**
   - Botón de la ficha: acento con texto blanco, padding 16px, radio 10px, 16px peso 600,
     ícono a la izquierda; hover palette2.
   - Quitar la barra fija inferior de móvil (`vehiculo.css`) y la regla
     `.single-vehiculo .dlr-whatsapp--flotante` que ocultaba el flotante
     (`whatsapp.css`).

8. **Tech Spec 10.8:** nuevo orden de la ficha, sin barra fija en móvil y flotante
   visible en la ficha. README: decisión registrada.

9. Verificar (desarrollador en navegador a 375, 768 y 1280 px; agente con `curl`):
    - Ficha contra el diseño con un vehículo completo (Jeep Wrangler, 3 fotos,
      equipamiento y descripción) y con uno mínimo (una foto, sin equipamiento ni
      descripción, sin color/transmisión/combustible).
    - Galería: flechas, teclado, deslizamiento, miniaturas y contador.
    - "Volver al catálogo" conserva filtros. WhatsApp con el mensaje del vehículo.
    - Sin barra fija en móvil y flotante visible; nada tapa el pie.
    - Foco visible; sin desbordes a 375px; sin valores sueltos fuera de `:root`.

10. `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "style(ficha): aplicar diseño aprobado a la ficha del vehículo"
    ```

## Cambios aplicados durante la ejecución (07-oct-2026)
- **`especificaciones.php` recibe `$args['seccion']`** (`especificaciones`, por defecto, o
  `equipamiento`) y se llama dos veces: las especificaciones van en el lateral y el
  equipamiento al final. Las filas llevan su ícono (`dlr_icono_svg()`).
- **"Contactar por" se ocultaba en móvil en todos los botones de WhatsApp**, también en el
  de la ficha (regla heredada de la variante del encabezado). Ahora solo aplica a
  `.dlr-whatsapp--header`, mobile first.
- **Variables nuevas en `:root`:** `--dlr-texto-titulo-ficha` (26/30/34),
  `--dlr-texto-precio-ficha` (30/32/36), `--dlr-texto-subtitulo-ficha` (18/19/20) y
  `--dlr-color-texto-cuerpo` (`#3d3c39`). Se quitaron `--dlr-texto-titulo-grande` y
  `--dlr-texto-cifra`, que ya nadie usaba.
- **`sizes` de la galería:** `(min-width: 1280px) 720px, (min-width: 1024px) 58vw, 92vw`
  (antes suponía la ficha de 1040px de ancho).
- **Margen de Kadence anulado** en `.single-vehiculo .content-area`; el espacio vertical lo
  da `.dlr-vehiculo` (40/32/16 px arriba).
- **Contenido del Jeep Wrangler:** su descripción trae HTML pegado de Google (`div` con
  clases y atributos `data-*`, comentarios). Se ve, pero con espacios irregulares; conviene
  volver a capturarla como texto limpio en el editor. No es del tema.
- **Verificación del agente:** Jeep (3 fotos, 4 de equipamiento, descripción), Nissan (2
  fotos, sin equipamiento) y BMW responden 200 sin errores PHP; el botón de WhatsApp lleva
  el mensaje del vehículo; lint en cero; sin valores sueltos. **Revisión visual pendiente
  del desarrollador** (024, 025 y 026 juntas).
