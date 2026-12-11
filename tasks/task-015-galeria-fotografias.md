# Task 015: Galería de fotografías de la ficha

## Estado
done

## Descripción
Convertir la imagen única de la ficha en una galería navegable: imagen principal
grande, flechas anterior/siguiente, tira de miniaturas, contador "3 / 12", soporte
de teclado y deslizamiento táctil. Sin librerías de terceros.

> **Nota de planeación:** para el avance del 02 de octubre basta la imagen principal
> de task-014. Esta task puede ejecutarse después del avance.

## Dependencias
- task-014 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 10.8, viñeta "Galería" (comportamiento exacto: flechas, `scroll-snap`, teclado, táctil, contador)
- Tech Spec, sección 10.9 (tamaños `dlr-ficha` y `dlr-miniatura`)
- Tech Spec, sección 5.3 (leer `dlr_galeria` con `get_post_meta( $id, 'dlr_galeria', false )` — devuelve N filas)
- Tech Spec, sección 2.3 y 11.3 (vanilla ES2020, cero dependencias de terceros)
- Tech Spec, sección 10.8, última viñeta (accesibilidad: `alt`, foco visible)
- PRD, requerimiento 14

## Instrucciones

1. **Ampliar `template-parts/vehiculo/galeria.php`**:
   - Armar el arreglo de imágenes: **primero la imagen destacada** (foto principal) y
     después los adjuntos de `dlr_galeria` **en su orden** (Tech Spec 10.8).
   - Leer la galería con `get_post_meta( $id, 'dlr_galeria', false )` — devuelve varias
     filas, una por ID de adjunto (Tech Spec 5.3). **No** usar `rwmb_meta()`.
   - Deduplicar: si el administrador subió la foto principal también en la galería, no
     mostrarla dos veces.
   - Si solo hay una imagen, renderizar la imagen sin flechas, sin miniaturas ni
     contador.

2. **Estructura HTML de la galería**:
   - Contenedor con la imagen principal en tamaño `dlr-ficha`
   - Botones "Anterior" y "Siguiente" con `aria-label` en español
   - Tira de miniaturas en tamaño `dlr-miniatura`, cada una como `<button>`
   - Contador de la forma `3 / 12`
   - Todas las imágenes con `wp_get_attachment_image()` para obtener `srcset` y
     `sizes` (Tech Spec 10.9)
   - La **primera** imagen con `loading="eager"` y `fetchpriority="high"`; las demás
     con `loading="lazy"`
   - `alt` de cada imagen con `dlr_alt_imagen()`: si el adjunto no tiene `alt`, se
     genera `"{Marca} {Modelo} {Año} – foto {n}"` (Tech Spec 10.8)

3. **Escribir `assets/js/galeria.js`** en vanilla ES2020, sin librerías, en un IIFE:
   - Cambiar la imagen principal al hacer clic en una miniatura o en las flechas
   - Actualizar el contador en cada cambio
   - **Teclado:** `←` y `→` navegan entre imágenes cuando la galería tiene el foco
     (Tech Spec 10.8)
   - **Táctil:** deslizar horizontalmente cambia de imagen. Implementarlo con
     `touchstart`/`touchend` comparando el desplazamiento, o dejando el contenedor con
     `overflow-x` y `scroll-snap` y sincronizando el estado con el evento `scroll`
   - Marcar la miniatura activa (clase BEM `--activa`) y reflejarlo con
     `aria-current="true"`
   - Deshabilitar "Anterior" en la primera imagen y "Siguiente" en la última, o hacer
     el ciclo circular — elegir una de las dos y ser consistente
   - **Sin JavaScript la galería debe seguir siendo usable:** las imágenes se ven en
     una tira con scroll nativo. No ocultar nada con CSS que dependa de JS para
     reaparecer.

4. **Agregar los estilos de la galería a `assets/css/vehiculo.css`**:
   - Tira de miniaturas con `scroll-snap` (Tech Spec 10.8)
   - Foco visible en flechas y miniaturas (accesibilidad AA)
   - Reservar la proporción de la imagen principal con `aspect-ratio` para evitar
     saltos de maquetación al cambiar de foto

5. **Agregar el comportamiento de "← Volver al catálogo"** si se dejó pendiente en
   task-014: si `document.referrer` pertenece al mismo sitio, el enlace apunta a esa
   URL (conservando los filtros); si no, a `/`. Validar el origen antes de usarlo,
   nunca confiar en el referrer sin comprobar el host.

6. Verificar manualmente en un vehículo con **al menos 5 fotos**:
   - Las flechas avanzan y retroceden; el contador coincide siempre con la imagen visible.
   - Las miniaturas cambian la imagen principal y la miniatura activa se distingue.
   - `←` y `→` funcionan con el teclado y el foco es visible al tabular.
   - En el celular el deslizamiento cambia de imagen sin trabarse.
   - La foto principal es siempre la primera de la galería.
   - Un vehículo con **una sola** foto no muestra flechas, miniaturas ni contador.
   - Un vehículo cuya foto principal también está en `dlr_galeria` no la repite.
   - Con JavaScript desactivado, todas las fotos siguen siendo visibles.
   - Las imágenes no provocan salto de maquetación al cambiar.

7. Correr `docker compose run --rm composer lint` — cero errores.

8. Commit:
    ```
    git commit -m "feat(vehiculo): agregar galería de fotografías con teclado y táctil"
    ```

## Criterio de aceptación
- La galería navega con flechas, miniaturas, teclado y deslizamiento táctil.
- El contador siempre refleja la imagen visible.
- La foto principal es la primera y nunca se duplica.
- Funciona con una sola imagen y sin JavaScript.
- Cero dependencias de terceros.
- PHPCS sin errores.

## Cambios aplicados durante la ejecución (30-sep-2026)
- **Enfoque de tira con `scroll-snap`** (la segunda opción del paso 3): la imagen
  principal es una tira horizontal con `scroll-snap-type: x mandatory`. Sin JavaScript se
  recorre con el scroll nativo; en móvil el deslizamiento es el del navegador. El JS
  sincroniza el estado con `scroll` (una vez por cuadro) y mueve la tira con `scrollTo`.
- **Sin ciclo:** "Anterior" se deshabilita (y se desvanece) en la primera foto y
  "Siguiente" en la última.
- **Flechas, contador y miniaturas llevan el atributo `hidden`** en el HTML y el JS lo
  quita: sin JS no sirven, y las fotos siguen visibles en la tira (no se oculta nada que
  haga falta sin JS). Con JS se oculta la barra de scroll de la tira.
- Se descartan IDs que no son imágenes (`wp_attachment_is_image`) además de deduplicar.
  El Porsche de prueba tiene su foto principal también en la galería: se ve como auto
  de una sola foto, sin controles.
- Miniaturas con `alt=""`: el botón ya dice "Ver foto 2 de 6" (evita leer el nombre
  dos veces). La tira de miniaturas centra la activa sin mover la página.
- Accesibilidad: `<section aria-roledescription="carrusel">`, cada foto "2 de 6", contador
  con `aria-live="polite"`, la tira es enfocable (`tabindex="0"`) para usar ← →.
- "← Volver al catálogo" ya estaba desde task-014.
- Verificación: el HTML se comprobó con curl (6 fotos, orden, dedupe, eager/lazy, alt);
  el comportamiento del JS lo verifica el desarrollador en el navegador (no hay navegador
  disponible para el agente).
