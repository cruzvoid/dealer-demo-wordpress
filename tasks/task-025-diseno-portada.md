# Task 025: Diseño aprobado — portada (filtro, tarjetas, paginación)

## Estado
done

## Descripción
Aplicar el diseño aprobado a la portada: título "Inventario", filtro, tarjeta de
vehículo, cuadrícula, estado vacío y paginación, en móvil, tablet y desktop. Usa solo
las variables `--dlr-*` creadas en la task-024.

## Dependencias
- task-024 (base global del diseño).

## Contexto relevante
- Tech Spec 10.8 (portada, cuadrícula, tarjeta, filtro, estado vacío), 10.3 (formatos),
  6.1 (parámetros GET).
- Diseño: marcos "Inventario" de `tasks/diseno/` (4a desktop 1280, 5a tablet 834,
  5c móvil 390). Ver task-024 para cómo leerlos y la tabla de valores.
- **Convención:** los valores escritos como `a/b/c` son desktop (≥1024px) / tablet
  (640–1023px) / móvil (<640px). Si se da uno solo, aplica a los tres.

## Instrucciones

1. **Título "Inventario":** se queda como `<h2 class="dlr-catalogo__titulo">` (el `<h1>`
   oculto con el nombre del sitio se conserva por SEO), con el aspecto del `<h1>` del
   diseño: 48/40/32 px, peso 600, `letter-spacing: -0.03em`. Padding superior de la
   sección 72/56/32 px.

2. **Íconos (plugin, `dlr_icono_svg()`):** agregar los trazos del diseño (24×24,
   `stroke`) para `auto` (marca), `calendario` (año), `velocimetro` (kilometraje),
   `etiqueta` (precio), `gota` (color), `transmision`, `combustible`, `flecha-derecha`,
   `flecha-izquierda`, `chevron-abajo` y `palomita`. Se toman del diseño. Siguen siendo SVG
   constantes con `aria-hidden="true"`. Se usan también en la task-026.

3. **Filtro (`filtro.php` + `catalogo.css`):**
   - Contenedor blanco con borde, radio 14px y padding 10px (8px móvil).
   - Cada `.dlr-filtro__campo` con ícono a la izquierda (auto, calendario, velocímetro)
     en color acento y chevron a la derecha; `select` con `appearance: none`, fondo
     palette8, sin borde, radio 8px, padding `13px 40px 13px 42px`, 15px (16px en móvil,
     para que iOS no haga zoom). Foco visible con `--dlr-foco`.
   - Layout: apilado (móvil), 2 columnas (tablet; con el tercer select de kilometraje, el
     tercero ocupa toda la fila), en línea con ancho por contenido (desktop, 250/220px).
   - "Filtrar" (solo sin JS) y "Limpiar filtros" con los estilos de botón y enlace
     nuevos, sin romper el layout.

4. **Tarjeta (`tarjeta.php` + `catalogo.css`):** sigue siendo la única plantilla y
   sigue clicable entera con el `::after` del enlace del título.
   - Fondo blanco, borde, radio 16px, imagen 3:2 sin padding.
   - Cuerpo con padding 20/18/16 px: nombre 19/18/18 px peso 600; año y kilometraje como
     **chips** (fondo palette8, radio 6px, 13px, ícono acento) en lugar de
     "2020 · 50,000 km" (vacíos no se imprimen); separador con borde y fila final con
     precio (22/20/20 px, peso 600) + "MXN" en 12px peso 500 color palette6, y círculo
     acento con flecha (36px; 44px en móvil), decorativo (`aria-hidden`).
   - **Plugin:** `dlr_formato_precio( $n, bool $con_moneda = true )`; con `false`
     devuelve solo "$700,000" para imprimir la moneda en su propio `<span>`. El resto de
     usos no cambia.
   - Hover (solo con puntero fino): sombra `--dlr-sombra-tarjeta` y `translateY(-3px)`;
     sin movimiento con `prefers-reduced-motion`. El foco del enlace se ve en toda la
     tarjeta (`:focus-within`).

5. **Cuadrícula:** 1/2/3 columnas (sin cambio), separación 16/20/24 px y margen superior
   24/32/40 px.

6. **Estado vacío (`vacio.php`):** texto en secundario 15px y botón secundario
   "Ver todo el inventario" con el estilo nuevo (el diseño solo muestra el texto).

7. **Paginación** (no viene en el diseño): números como píldoras (mín. 44×44px, radio
   999px, fondo blanco con borde); la página actual con fondo acento y texto blanco;
   "‹ Anterior"/"Siguiente ›" igual; puntos suspensivos sin caja. Centrada.

8. **Presentación ("Inicio")**, si tiene contenido: misma columna y escala tipográfica.

9. **Tech Spec 10.8:** tarjeta con chips e íconos y "MXN" separado; firma nueva de
   `dlr_formato_precio()` en 10.3.

10. Verificar (desarrollador en navegador a 375, 768 y 1280 px; agente con `curl`):
    - Portada contra el diseño; con 1, 2 y 3 selects; estado vacío (marca y año
      que no coincidan con ningún vehículo); paginación con filtros.
    - Sin JavaScript: botón "Filtrar" visible y funcional.
    - Teclado: foco visible en selects, tarjetas y paginación; tarjeta sin `<a>` anidados.
    - Sin desbordes horizontales a 375px; sin valores sueltos fuera de `:root`.

11. `docker compose run --rm composer lint` — cero errores.

12. Commit:
    ```
    git commit -m "style(catalogo): aplicar diseño aprobado a filtro, tarjetas y paginación"
    ```

## Cambios aplicados durante la ejecución (07-oct-2026)
- **Íconos extra** en `dlr_icono_svg()`: `chevron-izquierda` y `chevron-derecha` (flechas de
  la galería de la task-026), además de los 11 de la task.
- **`.dlr-chip` en `base.css`**, no en `catalogo.css`: lo comparten la tarjeta y la ficha.
- **Tamaños de la tarjeta en desktop** (19 y 22 px) como variables semánticas en `:root`:
  `--dlr-texto-titulo-tarjeta` y `--dlr-texto-precio-tarjeta`.
- **Precio alineado al fondo** de la tarjeta (`margin-top: auto`): en una fila, las tarjetas
  con nombre de 1 o 2 líneas dejan el precio a la misma altura.
- **Margen de Kadence anulado** en `.home .content-area`: el espacio vertical lo da
  `.dlr-portada` (72/56/32 px arriba, como el diseño).
- **Paginación mobile first:** la regla `max-width: 639px` de "Anterior/Siguiente" pasó a
  estilo base con reinicio en `min-width: 640px`.
- **Tablet, filtro:** a todo el ancho van el tercer hijo del formulario (el select de
  kilometraje o, si está apagado, el botón "Filtrar" sin JS) y "Limpiar filtros".
- **Verificación del agente:** portada sin errores PHP; 5 tarjetas con un solo `<a>` cada
  una; estado vacío con `/?marca=bmw&anio=2020`; lint en cero; sin valores sueltos en
  `catalogo.css`. La paginación no se ve en local (5 vehículos, menos de 12): su marcado no
  cambió. **Revisión visual pendiente del desarrollador** (junto con 024 y 026).
