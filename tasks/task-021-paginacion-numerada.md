# Task 021: Paginación numerada en lugar de "Ver más" acumulativo

## Estado
done

## Descripción
Reemplazar el "Ver más" con renderizado acumulativo (task-012 y task-013) por una
**paginación numerada** de 12 vehículos por página (`‹ Anterior 1 2 3 … 8 Siguiente ›`).

Decisión del desarrollador del 01-oct-2026, tras revisar en el navegador la task-013: al
volver a `?pagina=n` desde una ficha, la portada pinta `n × 12` tarjetas y el usuario
aterriza arriba de todo, sin saber dónde estaba. Con paginación numerada cada página
tiene siempre 12 tarjetas y "atrás" regresa a la misma página. Es el patrón de los
portales de autos (Mercado Libre, AutoTrader).

El endpoint `GET /wp-json/dlr/v1/catalogo` se queda sin consumidor y **se elimina**: un
endpoint público sin uso solo agrega superficie de ataque. El código queda en el
historial de git (commit de task-013).

## Dependencias
- task-012 y task-013 (completadas; esta task las modifica)

## Contexto relevante
- Tech Spec 6.1 (parámetros GET), 6.2 (endpoint, se elimina), 12.4 (escalabilidad)
- Tech Spec 10.8 (portada) y 12.3 (`noindex, follow` con `pagina` > 1, sin cambios)

## Instrucciones

1. **`DLR_Catalogo_Query`:**
   - `args( $filtros )` sin el parámetro `$acumulativo`: `posts_per_page` = 12 y
     `paged` = `pagina`.
   - Quitar `hay_mas()` y `MAX_PAGINAS`: sin acumulación no hay costo que limitar.
     `pagina` es cualquier entero ≥ 1; inválido → 1.

2. **Eliminar el endpoint:** `class-rest-catalogo.php`, su `require_once` e
   instanciación, y "endpoint REST" de la descripción del plugin.

3. **`front-page.php`:** quitar "Ver más" y agregar, debajo de la cuadrícula, la
   paginación en `template-parts/catalogo/paginacion.php`:
   - `paginate_links()` con `type => 'array'`; la página 1 enlaza a `/` (sin
     `?pagina=1`); conserva `marca` y `anio`; anterior/siguiente con texto visible.
   - Envuelta en `<nav aria-label="Paginación del inventario">`; la página actual
     con `aria-current="page"` (lo pone WordPress).
   - Los enlaces terminan en `#inventario` (id de la sección del catálogo) para que
     la página nueva abra en la cuadrícula y no en la presentación.
   - Solo si hay más de una página.
   - Si `pagina` es mayor que la última (enlace viejo, inventario que se redujo), se
     muestra el estado vacío con su enlace a `/`.

4. **`catalogo.js`:** quitar la lógica de "Ver más"; queda solo el filtro
   autoenviable. **`functions.php`:** quitar `window.dlrCatalogo` (ya no hay endpoint).

5. **CSS:** quitar los estilos de "Ver más" y agregar los de la paginación (áreas
   táctiles de 44 px, página actual resaltada, se acomoda en móvil).

6. **Documentación:** Tech Spec (6, 6.1, 6.2, 3.x, 10.x, 12.4 y menciones al endpoint),
   `CLAUDE.md`, `README.md`, nota en task-012 y task-013, y ajustar task-018, task-019
   y task-020 (ya no hay endpoint propio que verificar).

7. Verificar con `curl` (y el desarrollador en el navegador):
   - `/` → 12 tarjetas y paginación; `/?pagina=2` → las 12 siguientes; la última
     página trae el resto.
   - Los enlaces conservan `marca`/`anio`, la página 1 apunta a `/` y todos llevan
     `#inventario`.
   - Con un filtro de una sola página no hay paginación.
   - `/?pagina=99` → estado vacío; `/?pagina=abc` → página 1.
   - `/?pagina=2` sigue con `noindex, follow` y un solo canonical.
   - `/wp-json/dlr/v1/catalogo` → 404.

8. `docker compose run --rm composer lint` — cero errores.

9. Commit:
   ```
   git commit -m "refactor(catalogo): reemplazar Ver más acumulativo por paginación numerada"
   ```

## Cambios aplicados durante la ejecución (01-oct-2026)
- Verificado con `curl` (27 vehículos publicados): `/` y `/?pagina=2` con 12 tarjetas,
  `/?pagina=3` con 3; página actual con `aria-current="page"`; la página 1 enlaza a `/`;
  todos los enlaces con `#inventario`; con filtros, los enlaces conservan `marca` y
  `anio` (probado renderizando la plantilla con WP-CLI, porque ningún filtro llega a 13
  vehículos); `/?marca=bmw` (8) sin paginación; `/?pagina=99` → estado vacío;
  `/?pagina=abc` → página 1; `/?pagina=2` con `noindex, follow` y un canonical;
  `/wp-json/dlr/v1/catalogo` → 404; la portada ya no imprime `window.dlrCatalogo`.
- En móvil (< 640 px), "Anterior" y "Siguiente" ocupan media fila cada uno sobre los
  números (`:has()`); en navegadores sin `:has()` quedan en línea con los números.
- **Bug encontrado por el desarrollador en el navegador:** los enlaces no cambiaban de
  página porque el JS de Kadence intercepta los enlaces con `#` de la misma ruta. Se
  corrigió con la clase `scroll-ignore` en los enlaces (DEVNOTES).
- **Pendiente del desarrollador:** revisión visual en el navegador (375/768/1280 px).

## Criterio de aceptación
- Cada página muestra 12 vehículos como máximo; "atrás" desde una ficha regresa a la
  misma página.
- La paginación conserva los filtros, es accesible y funciona sin JavaScript.
- No queda código ni documentación vigente del endpoint REST ni del renderizado
  acumulativo.
- PHPCS sin errores.
