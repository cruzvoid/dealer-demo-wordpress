# Task 017: SEO nativo y página 404

## Estado
done

## Descripción
Implementar todo el SEO del sitio **sin plugin de SEO**: meta descripción, Open Graph,
canonical, robots y ajustes del sitemap nativo de WordPress. Además, la plantilla 404
con el mensaje especial para vehículos que ya no están disponibles.

## Dependencias
- task-014 (la ficha del vehículo debe existir)
- task-012 (la portada, para el canonical y el `noindex` con filtros)

## Contexto relevante
- Tech Spec, sección 12.3 "SEO (nativo, sin plugin)" — es la especificación completa de esta task
- Tech Spec, sección 6.1 (`noindex, follow` y canonical propio en la portada con filtros)
- Tech Spec, sección 10.8, viñeta "404 en `/autos/*`" (texto y comportamiento exactos)
- Tech Spec, sección 5.1 (el CPT no tiene archivo; `/autos/` redirige 301 a `/`)
- PRD, requerimiento 31 (título, descripción y enlace amigable por vehículo; sitemap)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-seo.php` con la clase `DLR_SEO`.
   **Todo el SEO vive aquí** (Tech Spec 12.3).

2. **Título:** se usa el nativo de WordPress. Solo cambiar el separador a `|` con el
   filtro `document_title_separator` (Tech Spec 12.3). En la ficha el título resultante
   debe ser `{Marca} {Modelo} {Versión} {Año} | {Nombre del sitio}` — ya lo da el
   `post_title` de task-006, no hay que construirlo.

3. **Meta descripción** en `wp_head` (Tech Spec 12.3):
   - **Ficha:**
     ```
     {Marca} {Modelo} {Versión} {Año} seminuevo, {km} km. Precio: {precio}. Contáctanos por WhatsApp.
     ```
     Usar `dlr_formato_km()` y `dlr_formato_precio()`. Omitir la versión si está vacía.
   - **Portada:** el extracto de la página "Inicio"; si está vacío, la descripción del sitio.
   - Recortar a ~160 caracteres con `mb_substr()` sin cortar palabras a la mitad.
   - Escapar con `esc_attr()`.

4. **Open Graph** en `wp_head`, para la vista previa al compartir por WhatsApp
   (Tech Spec 12.3):
   - `og:title`, `og:description`, `og:url`, `og:site_name`
   - `og:type` = `website` en la portada, `article` en la ficha
   - `og:locale` = `es_MX`
   - `og:image`: en la ficha, la foto principal en tamaño **`dlr-ficha`**; en la
     portada, el logo del sitio o una imagen definida en ajustes
   - Incluir `og:image:width` y `og:image:height` (mejora la vista previa en WhatsApp)

5. **Canonical:**
   - En las fichas lo emite WordPress de forma nativa: **no duplicarlo**.
   - En la portada con parámetros, emitir `<link rel="canonical" href="{portada}">`
     propio (Tech Spec 6.1). Si esto ya se implementó en task-012, consolidarlo aquí
     y quitarlo de la plantilla — el SEO debe vivir en un solo lugar.

6. **Robots:** con el filtro nativo `wp_robots`, emitir `noindex, follow` cuando la
   portada tenga `marca`, `anio` o `pagina` > 1 (Tech Spec 6.1 y 12.3). Los vehículos
   se indexan por su propia URL, no por vistas filtradas.

7. **Sitemap nativo** (`/wp-sitemap.xml`, Tech Spec 12.3):
   - Confirmar que incluye el post type `vehiculo` (solo publicados) y las páginas.
   - **Excluir el proveedor de usuarios:** `wp_sitemaps_add_provider` devolviendo
     `false` para `users`.
   - La taxonomía `marca` no aparece porque es `public => false` (task-003) — solo
     verificarlo.
   - Verificar que al pasar un vehículo a borrador o papelera sale del sitemap.

8. **Crear `themes/dlr-kadence-child/404.php`** (Tech Spec 10.8, viñeta "404"):
   - Debe responder con código HTTP **404** real (no 200 con mensaje).
   - Si la URL solicitada empieza con `/autos/`, mostrar el mensaje especial:
     ```
     Este vehículo ya no está disponible.
     ```
     más un botón al catálogo y el botón de WhatsApp genérico
     (`[dlr_whatsapp_boton variante="header"]` o el helper directo).
   - Para cualquier otra URL, un 404 genérico con enlace al inicio.
   - Detectar el prefijo con `$_SERVER['REQUEST_URI']` saneado, o mejor, comprobando
     `get_query_var('post_type')`. Nunca imprimir la URL solicitada sin escapar.

9. En `dlr-inventario.php`, agregar el `require_once` y la instanciación de `DLR_SEO`.

10. Verificar:
    - Ver el código fuente de una ficha: título con `|`, meta descripción con km y
      precio, y todas las etiquetas Open Graph con la foto principal.
    - Ver el código fuente de la portada limpia: **sin** `noindex`.
    - Ver el código fuente de `/?marca=bmw`: **con** `noindex, follow` y canonical a `/`.
    - `curl -s http://localhost:8080/wp-sitemap.xml` incluye el sitemap de vehículos y
      **no** el de usuarios.
    - Pasar un vehículo a borrador y confirmar que desaparece del sitemap.
    - Visitar `/autos/no-existe-123/` → mensaje "Este vehículo ya no está disponible."
      con los dos botones, y código 404:
      ```
      curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/autos/no-existe-123/
      ```
    - Visitar `/pagina-que-no-existe/` → 404 genérico.
    - Visitar `/autos/` → redirige con **301** a `/` (implementado en task-003):
      ```
      curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' http://localhost:8080/autos/
      ```
    - Pegar la URL de una ficha en un chat de WhatsApp y confirmar que la vista previa
      muestra la foto y el título.

11. Correr `docker compose run --rm composer lint` — cero errores.

12. Commit:
    ```
    git commit -m "feat: agregar SEO nativo, Open Graph y página 404 de vehículos"
    ```

## Nota de task-012 (agregada 29-sep-2026)
- El `noindex, follow` de la portada con filtros **se dejó para esta task** (task-012
  paso 2 lo permite): hoy `/?marca=bmw` no lleva `noindex`.
- **WordPress ya emite `<link rel="canonical" href="/">` en la portada**, incluso con
  parámetros (`/?marca=bmw&pagina=2`), porque es una página estática. **No agregar un
  canonical propio en la portada**: quedarían dos. Verificar con
  `curl -s "http://localhost:8080/?marca=bmw" | grep -c 'rel="canonical"'` → debe ser `1`.

## Cambios aplicados durante la ejecución (01-oct-2026)
- **Canonical:** no se agregó uno propio (nota de task-012). WordPress emite uno solo,
  a `/`, en la portada con o sin parámetros. Tech Spec 6.1 y 12.3 actualizados.
- **`noindex, follow`** se decide con la entrada cruda (`marca` o `anio` no vacíos, o
  `pagina` > 1), no con la saneada: `/?marca=inexistente` muestra el catálogo completo en
  otra URL y tampoco debe indexarse. `?pagina=1` sigue indexable.
- **Extracto en páginas:** `DLR_SEO` activa `excerpt` en `page`; sin eso la página
  "Inicio" no tiene caja de extracto y la portada no podría tener descripción propia. Hoy
  el extracto y la descripción del sitio están vacíos, así que la portada **no** emite
  meta descripción ni `og:description` hasta que se capture uno de los dos.
- **`og:image` de la portada:** el logo del sitio (`custom_logo`), a tamaño completo. No se
  agregó una imagen en Ajustes (la opción `dlr_ajustes` no la contempla en el Tech Spec
  5.4). Sin logo, la portada no lleva `og:image`.
- **Recorte de la descripción** a 160 caracteres sin partir palabras, con `…`.
- **`.dlr-boton` pasó de `catalogo.css` a `base.css`**: el 404 lo usa y `catalogo.css`
  solo se carga en la portada. Estilos del 404 en `assets/css/pagina-404.css`, encolado
  solo con `is_404()`.
- **404:** se detecta `/autos/*` con `get_query_var( 'post_type' )`; la URL solicitada no
  se imprime. El botón de WhatsApp solo se pinta si existe el shortcode (plugin activo) y
  hay número configurado.
- **Sitemap:** el índice ya no lista usuarios. `/wp-sitemap-users-1.xml` responde 200 con
  la portada (comportamiento del core), sin datos de usuarios. El índice también incluye
  entradas y categorías porque existe la entrada de ejemplo "Hello world!".
- Verificado con `curl`: ficha (título con `|`, descripción con km y precio, Open Graph
  con la foto principal), portada limpia sin `noindex`, `?marca=`, `?anio=`, `?pagina=2`
  con `noindex, follow` y un solo canonical, vehículo a borrador sale del sitemap y
  vuelve al publicarlo, 404 de `/autos/no-existe-123/` y genérico con código 404,
  `/autos/` → 301 a `/`. **Pendiente del desarrollador:** vista previa en WhatsApp (en
  local no es accesible desde fuera; queda para producción) y revisión visual del 404.

## Criterio de aceptación
- Cada ficha tiene título, meta descripción y Open Graph propios.
- La portada filtrada es `noindex, follow` con canonical a `/`.
- El sitemap incluye vehículos publicados y excluye usuarios.
- `/autos/inexistente/` responde 404 con el mensaje especial y los dos botones.
- PHPCS sin errores.
