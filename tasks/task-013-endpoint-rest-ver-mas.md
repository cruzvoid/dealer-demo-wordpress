# Task 013: Endpoint REST del catálogo y botón "Ver más" con JavaScript

## Estado
done

> **Reemplazada por task-021 (01-oct-2026).** El endpoint y el "Ver más" con
> JavaScript se eliminaron al cambiar a paginación numerada. Esta task queda como
> historial; su código está en el commit `96d0643`.

## Descripción
Crear el único endpoint propio del proyecto, `GET /wp-json/dlr/v1/catalogo`, que
devuelve el siguiente bloque de tarjetas ya renderizado en HTML, y hacer que
`catalogo.js` intercepte el botón "Ver más" para cargarlas sin recargar la página.

El endpoint **reutiliza la misma plantilla `tarjeta.php`** que la portada
(Tech Spec 3.3), por eso esta task va después de task-012 y no antes.

> **Nota de planeación:** con pocos vehículos de prueba el botón "Ver más" casi no se
> nota. Si el tiempo aprieta antes del avance del 02 de octubre, esta task puede
> ejecutarse después: el "Ver más" de task-012 ya funciona como enlace normal.

## Dependencias
- task-012 (debe estar completada: el endpoint reutiliza `tarjeta.php`)
- task-011 (el inline script con `window.dlrCatalogo.endpoint`)

## Contexto relevante
- Tech Spec, sección 6.2 completa (contrato del endpoint: params, respuesta, códigos, comportamiento de `catalogo.js`)
- Tech Spec, sección 6.1 (renderizado acumulativo y actualización de la URL)
- Tech Spec, sección 3.3 (`tarjeta.php` se reutiliza desde el endpoint)
- Tech Spec, sección 10.4 (errores REST como `WP_Error` con código `dlr_*`)
- Tech Spec, sección 2.3 (vanilla ES2020, sin jQuery, sin librerías)
- PRD, requerimiento 9 (paginación o carga progresiva)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-rest-catalogo.php` con la clase
   `DLR_REST_Catalogo`, registrando la ruta en el hook `rest_api_init`:
   - Namespace `dlr/v1`, ruta `/catalogo`, método `GET`
   - `permission_callback` = `__return_true` (público, solo lectura — Tech Spec 6.2)

2. Definir los `args` con validación en el propio `register_rest_route`
   (Tech Spec 6.2):

   | Parámetro | Tipo | Requerido | Validación |
   |---|---|---|---|
   | `pagina` | integer | Sí | `minimum` 2, `maximum` 50 |
   | `marca` | string | No | `sanitize_callback: sanitize_title`; `validate_callback`: el término existe |
   | `anio` | integer | No | `validate_callback`: está en `DLR_Catalogo_Query::anios_disponibles()` |

   `pagina` empieza en 2 porque el bloque 1 lo pinta la portada.

3. En el callback:
   - Sanear con `DLR_Catalogo_Query::sanear_filtros()`
   - Construir la query con `DLR_Catalogo_Query::args( $filtros, false )` —
     **no acumulativo**: solo las 12 tarjetas de ese bloque (Tech Spec 6.2)
   - Renderizar las tarjetas capturando la salida de `tarjeta.php` con
     `ob_start()` / `ob_get_clean()`, usando **la misma plantilla** que la portada
   - Restaurar el estado global con `wp_reset_postdata()`

4. Devolver exactamente esta forma de respuesta (Tech Spec 6.2):
   ```json
   {
     "html": "<article class=\"dlr-tarjeta\">…</article>",
     "pagina": 2,
     "por_pagina": 12,
     "total": 31,
     "hay_mas": true
   }
   ```
   - `html` contiene **solo** las tarjetas de ese bloque.
   - `hay_mas` = `DLR_Catalogo_Query::hay_mas( $pagina, $total )`
   - Si el bloque está vacío: `html: ""`, `hay_mas: false`, código **200** (no 404).

5. Manejo de errores (Tech Spec 6.2, tabla de códigos):
   - 400 lo genera WordPress solo, a partir de los `args` (formato
     `rest_invalid_param`). No implementarlo a mano.
   - 405 lo maneja WordPress.
   - 500: capturar el fallo, registrarlo con `dlr_log()` y responder un `WP_Error`
     con código `dlr_error_interno`, mensaje
     "No se pudieron cargar más vehículos." y `status` 500.

6. **Escribir `assets/js/catalogo.js`** en vanilla ES2020, sin jQuery, encapsulado en
   un IIFE (Tech Spec 10.1). Dos responsabilidades:

   **a) Filtro autoenviable** (Tech Spec 10.8, viñeta "Filtro"):
   - Ocultar el botón "Filtrar" (solo es necesario sin JavaScript)
   - Enviar el formulario al disparar `change` en cualquiera de los dos `<select>`

   **b) Botón "Ver más"** — los 6 pasos del Tech Spec 6.2, en orden:
   1. Al hacer clic: `preventDefault()`, deshabilitar el botón y poner el texto "Cargando…"
   2. `fetch` a `window.dlrCatalogo.endpoint` con los filtros actuales y
      `pagina = actual + 1`
   3. Insertar `html` al final de la cuadrícula e actualizar la URL con
      `history.replaceState` a `?pagina={n}&...` (acumulativa, Tech Spec 6.1) —
      **`replaceState`, no `pushState`**: así el botón "atrás" regresa a la ficha o al
      sitio anterior, no recorre los bloques
   4. Si `hay_mas` es `false`, ocultar el botón
   5. Si hay error de red o la respuesta no es 200: restaurar el botón y mostrar
      debajo el texto exacto "No se pudieron cargar más vehículos. Intenta de nuevo."
   6. Mover el foco al primer vehículo nuevo insertado (accesibilidad)
   - Restaurar siempre el texto original del botón al terminar, éxito o error.

7. En `dlr-inventario.php`, agregar el `require_once` y la instanciación.

8. Verificar el endpoint directamente:
   ```
   curl -s 'http://localhost:8080/wp-json/dlr/v1/catalogo?pagina=2' | head -c 400
   curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8080/wp-json/dlr/v1/catalogo?pagina=1'    # 400
   curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8080/wp-json/dlr/v1/catalogo?pagina=99'   # 400
   curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8080/wp-json/dlr/v1/catalogo?pagina=2&marca=noexiste'  # 400
   curl -s -X POST -o /dev/null -w '%{http_code}\n' 'http://localhost:8080/wp-json/dlr/v1/catalogo?pagina=2'  # 405
   ```
   Para probar de verdad hacen falta **más de 12 vehículos publicados**: sembrar
   temporalmente los que falten con WP-CLI.

9. Verificar en el navegador:
   - Con JavaScript activo, "Ver más" agrega 12 tarjetas sin recargar y la URL pasa a
     `?pagina=2`.
   - Al agotarse el inventario, el botón desaparece.
   - Cambiar un `<select>` recarga la portada con el filtro aplicado; el botón
     "Filtrar" no se ve.
   - Simular un fallo (cortar la red en las herramientas del navegador): aparece el
     mensaje de error y el botón vuelve a estar usable.
   - Con JavaScript **desactivado**, "Ver más" sigue funcionando como enlace y el
     botón "Filtrar" reaparece.
   - Las tarjetas cargadas por el endpoint se ven **idénticas** a las de la portada
     (misma plantilla).

10. Correr `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat(catalogo): agregar botón Ver más con endpoint REST"
    ```

## Cambios aplicados durante la ejecución (01-oct-2026)
- **POST responde 404, no 405** (`rest_no_route`, comportamiento de WordPress 6.8). Tech
  Spec 6.2 corregido; detalle en DEVNOTES.
- **`total` en bloque vacío:** `WP_Query` no cuenta si la página viene vacía; se agregó
  `contar()` para devolver el total real (DEVNOTES).
- **Validación de `anio`:** el `validate_callback` propio llama primero a
  `rest_validate_request_arg()`, porque un callback propio reemplaza la validación de
  tipo de WordPress. `anio=` vacío da 400; `marca=` vacío se acepta como "sin filtro".
- **Plantilla faltante → 500:** si el tema activo no tiene `tarjeta.php`,
  `get_template_part()` devuelve `false` y el endpoint responde `dlr_error_interno`
  (500) con registro en `dlr_log()`, igual que ante cualquier excepción.
- **Índice de tarjeta global** (`(pagina - 1) × 12 + i`): las tarjetas del endpoint son
  byte a byte idénticas a las de la portada en `?pagina=2` (verificado), incluido
  `loading="lazy"`.
- **Textos de `catalogo.js`** ("Cargando…" y el error) llegan por `window.dlrCatalogo.textos`
  con `__()`, para que todas las cadenas visibles pasen por el text domain.
- **"Ver más" es un `<a>`:** se "deshabilita" con `aria-disabled` y un candado contra
  doble clic; tras cargar, su `href` pasa a la página siguiente (sigue sirviendo sin JS o
  al abrirlo en otra pestaña). Se oculta también al llegar a la página 50.
- `.dlr-catalogo__mas[hidden]` en CSS: su `display: flex` anulaba el atributo `hidden`.
- **El filtro autoenviable (6a) ya existía** desde task-012; no se tocó.
- Verificado con `curl` y 22 vehículos sembrados (27 publicados): contrato de la
  respuesta, bloques 2 y 3, bloque vacío, filtros, todos los 400 y tarjetas idénticas.
  **Pendiente del desarrollador (sin navegador para el agente):** paso 9 completo en el
  navegador.

## Criterio de aceptación
- El endpoint devuelve el contrato exacto del Tech Spec 6.2 y valida sus parámetros.
- Las tarjetas del endpoint son idénticas a las de la portada (misma plantilla).
- "Ver más" funciona con y sin JavaScript.
- El error de red muestra el mensaje definido y deja el botón usable.
- PHPCS sin errores.
