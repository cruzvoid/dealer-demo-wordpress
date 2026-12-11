# Task 012: Portada con filtro, cuadrícula y tarjetas

## Estado
done

> **Modificada por task-021 (01-oct-2026).** El enlace "Ver más" y el renderizado
> acumulativo se reemplazaron por paginación numerada (`template-parts/catalogo/paginacion.php`).

## Descripción
Maquetar la portada del sitio: la presentación de la agencia, el filtro por marca y
año, la cuadrícula de tarjetas de vehículos, el estado vacío y el enlace "Ver más"
como enlace real (sin JavaScript todavía).

**Es la vista más importante del avance del 02 de octubre:** es lo primero que el
cliente va a ver.

## Dependencias
- task-010 (la consulta del catálogo)
- task-011 (base del child theme)

## Contexto relevante
- Tech Spec, sección 10.8 "Diseño y maquetación" (cuadrícula, tarjeta, filtro, estado vacío — reglas exactas)
- Tech Spec, sección 6.1 (parámetros GET, renderizado acumulativo, "Ver más" como enlace real, `noindex`)
- Tech Spec, sección 3.2 (archivos: `front-page.php` y `template-parts/catalogo/*`)
- Tech Spec, sección 3.3 (`tarjeta.php` renderiza UNA tarjeta y no hace consultas propias)
- Tech Spec, sección 10.9 (usar `wp_get_attachment_image()`, `fetchpriority` en las 3 primeras)
- Tech Spec, sección 7.4 (escapar toda salida)
- PRD, requerimientos 7, 8, 9, 10 y 11

## Instrucciones

1. **Crear `themes/dlr-kadence-child/front-page.php`** con este orden
   (Tech Spec 10.8, viñeta "Portada"):
   1. El contenido de la página "Inicio" (la presentación de la agencia, editable con
      Gutenberg por el administrador). Imprimirlo con `the_content()` filtrado o
      `wp_kses_post()`.
   2. El filtro (`template-parts/catalogo/filtro.php`)
   3. La cuadrícula (`template-parts/catalogo/cuadricula.php`)
   4. El enlace "Ver más"
   - Envolver todo con `get_header()` y `get_footer()` de Kadence.
   - Leer los filtros con `DLR_Catalogo_Query::sanear_filtros()` a partir de `$_GET`
     y ejecutar **una sola** `WP_Query` con `DLR_Catalogo_Query::args( $filtros, true )`
     (acumulativo).

2. **Emitir `noindex, follow` y canonical propio** cuando haya `marca`, `anio` o
   `pagina` > 1 (Tech Spec 6.1):
   - `noindex` con el filtro nativo `wp_robots`
   - `<link rel="canonical" href="<URL de la portada>">` propio en `wp_head`
   - Puede implementarse aquí o dejarse a `class-seo.php` (task-017); si se deja para
     después, anotarlo en `DEVNOTES.md` para no perderlo.

3. **Crear `template-parts/catalogo/filtro.php`** (Tech Spec 10.8, viñeta "Filtro"):
   - Un `<form method="get" action="/">` con dos `<select>`:
     - Marca: primera opción "Todas las marcas" con valor vacío, luego
       `DLR_Catalogo_Query::marcas_disponibles()`
     - Año: primera opción "Todos los años" con valor vacío, luego
       `DLR_Catalogo_Query::anios_disponibles()`
   - Marcar como `selected` la opción activa.
   - Un botón "Filtrar" **visible solo sin JavaScript**: darle una clase que
     `catalogo.js` (task-013) oculte, o envolverlo en `<noscript>`. Con JavaScript el
     formulario se envía al cambiar un `<select>`.
   - Un enlace "Limpiar filtros" a `/`, **visible solo si hay filtros activos**.
   - Etiquetas `<label>` asociadas a cada `<select>` (accesibilidad). Si el diseño no
     las muestra, usar la clase `.dlr-solo-lectores` de task-011, nunca omitirlas.
   - **No incluir `pagina` como campo oculto:** al cambiar un filtro la paginación
     debe reiniciarse.

4. **Crear `template-parts/catalogo/cuadricula.php`**:
   - Recorre la `WP_Query` recibida e incluye `tarjeta.php` por cada vehículo.
   - Si no hay resultados, incluye `vacio.php`.
   - **No hace consultas propias** (Tech Spec 3.3): recibe la query como argumento vía
     `get_template_part( ..., array( 'query' => $q ) )`.
   - Contenedor con la cuadrícula responsiva (Tech Spec 10.8):
     1 columna < 640 px · 2 columnas 640–1023 px · 3 columnas ≥ 1024 px · máximo 1280 px.

5. **Crear `template-parts/catalogo/tarjeta.php`** — renderiza **una sola** tarjeta
   (Tech Spec 3.3 y 10.8, viñeta "Tarjeta"):
   - `<article class="dlr-tarjeta">`
   - Imagen en proporción 3:2 con el tamaño `dlr-tarjeta`, siempre con
     `wp_get_attachment_image()` para obtener `srcset`, `sizes` y `loading="lazy"`
     (Tech Spec 10.9). El `alt` se genera con `dlr_alt_imagen()` de task-008.
   - **Las 3 primeras tarjetas** llevan `loading="eager"` y `fetchpriority="high"`
     (Tech Spec 10.9). Pasar el índice del bucle como argumento.
   - Datos visibles: marca y modelo, luego `año · kilometraje`, y el **precio
     destacado** (PRD 8). Formatear con `dlr_formato_precio()` y `dlr_formato_km()`.
   - **Toda la tarjeta clicable sin anidar `<a>`** (Tech Spec 10.8): un único `<a>` en
     el título con un pseudo-elemento `::after` que cubra el `<article>`
     (`position: absolute; inset: 0`), y `position: relative` en el `<article>`.
   - Escapar todo con `esc_html()` / `esc_url()`. Si un campo opcional está vacío,
     **no renderizar su fila** (Tech Spec 10.3).

6. **Crear `template-parts/catalogo/vacio.php`** (Tech Spec 10.8, "Estado vacío"):
   - Texto exacto: "No encontramos vehículos con esos filtros."
   - Enlace "Ver todo el inventario" apuntando a `/`.

7. **Agregar el enlace "Ver más"** al final de `front-page.php`:
   - Es un **enlace real**: `<a href="/?pagina=2&marca=...&anio=...">Ver más</a>`
     (Tech Spec 6.1, última viñeta). Sin JavaScript funciona como navegación normal.
   - Conservar los filtros activos en la URL y subir `pagina` en 1.
   - Renderizarlo **solo si** `DLR_Catalogo_Query::hay_mas( $pagina, $q->found_posts )`
     y `pagina < 50`.
   - Darle un `id` o clase estable para que `catalogo.js` lo intercepte en task-013.

8. **Escribir `assets/css/catalogo.css`** con la maquetación del filtro, la cuadrícula
   y la tarjeta. Estilo minimalista y elegante (PRD sección 6): mucho espacio en
   blanco, tipografía sobria, la fotografía como protagonista. Clases BEM con prefijo
   `dlr-` (`.dlr-tarjeta`, `.dlr-tarjeta__precio`) y variables `--dlr-*` de task-011.

9. Verificar manualmente:
   - `http://localhost:8080` muestra la presentación y la cuadrícula con los vehículos
     de prueba.
   - Un vehículo en **borrador** no aparece; al publicarlo, aparece.
   - Filtrar por marca y por año funciona y la URL refleja los parámetros.
   - Filtrar por una combinación sin resultados muestra el estado vacío.
   - "Limpiar filtros" solo aparece con filtros activos y regresa a `/`.
   - `?marca=noexiste&anio=1800&pagina=999` no rompe nada: se ignoran los inválidos.
   - Con más de 12 vehículos publicados aparece "Ver más"; al hacer clic, la URL pasa
     a `?pagina=2` y se ven 24 vehículos (acumulativo).
   - Toda la tarjeta es clicable y lleva a `/autos/{slug}/`.
   - Revisar en 375 px, 768 px y 1280 px de ancho: 1, 2 y 3 columnas.
   - En el código fuente de `?marca=bmw` aparece `noindex` y el canonical a `/`.

10. Correr `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat(catalogo): agregar portada con filtro, cuadrícula y tarjetas"
    ```

## Cambios aplicados durante la ejecución (29-sep-2026)
- **`noindex` y canonical:** se dejaron para task-017 (`class-seo.php`), como permite el
  paso 2. WordPress ya emite el canonical a `/` en la portada; nota en task-017.
- **`<h1>` oculto** con el nombre del sitio (`.dlr-solo-lectores`): Kadence muestra el
  nombre como `<p class="site-title">` y la portada no tenía `<h1>`. Si la presentación
  de "Inicio" usa títulos, deben ser H2.
- **Encabezado "Inventario" (H2)** sobre el filtro; las tarjetas usan H3.
- **Filtro autoenviable ya implementado** en `catalogo.js` (la parte del filtro; "Ver más"
  queda para task-013). El botón "Filtrar" se oculta con la clase `.dlr-filtro--js`, que
  el script agrega: sin JavaScript sigue visible. Al enviar, los `<select>` vacíos se
  deshabilitan para no dejar `&anio=` vacío en la URL, y se rehabilitan en `pageshow`
  (volver con "atrás").
- **`sizes` explícito** en la imagen de la tarjeta según las columnas, para que el
  navegador no descargue una imagen más grande de lo necesario.
- Si el plugin está desactivado, la portada muestra la presentación sin catálogo (sin
  error fatal).
- La revisión visual en 375/768/1280 px no se pudo hacer desde el agente (Playwright sin
  Chrome instalado en el host); queda en la verificación manual.

## Criterio de aceptación
- La portada muestra el catálogo filtrable y responsivo, solo con vehículos publicados.
- El filtro y "Ver más" funcionan **sin JavaScript**.
- Las tarjetas son clicables y llevan a la ficha.
- Sin errores 404 de imágenes ni de assets.
- PHPCS sin errores.
