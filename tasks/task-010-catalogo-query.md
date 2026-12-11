# Task 010: Consulta única del catálogo

## Estado
done

## Descripción
Crear `class-catalogo-query.php`, la **única fuente** de los argumentos de `WP_Query`
del catálogo y de la lista de años disponibles. La consumen tanto la portada
(task-012) como el endpoint REST (task-013), para garantizar que el filtro, el orden
y la paginación se comporten igual en ambos caminos.

**Regla arquitectónica:** esta clase **nunca imprime HTML** (Tech Spec 3.3). Solo
devuelve datos y argumentos.

## Dependencias
- task-008 (debe estar completada antes de ejecutar esta)

## Contexto relevante
- Tech Spec, sección 3.3 (responsabilidad del archivo: única fuente de los args, no imprime HTML)
- Tech Spec, sección 6.1 "Parámetros GET de la portada" (validación de `marca`, `anio`,
  `pagina`; renderizado acumulativo; bloque de 12; orden `post_date DESC`)
- Tech Spec, sección 5.5 "Consulta de años disponibles" (SQL literal)
- Tech Spec, sección 12.4 (máximo 50 bloques)
- Tech Spec, sección 7.4 (solo `WP_Query` o `$wpdb->prepare`)
- PRD, requerimientos 9, 10 y 11 (más de 20 vehículos, solo disponibles, filtro por marca y año)

## Instrucciones

1. Crear `plugins/dlr-inventario/includes/class-catalogo-query.php` con la clase
   `DLR_Catalogo_Query`. Métodos estáticos.

2. Definir la constante de clase `POR_PAGINA = 12` y `MAX_PAGINAS = 50`
   (Tech Spec 6.1 y 12.4).

3. **`DLR_Catalogo_Query::anios_disponibles(): array`**
   - Ejecutar la consulta del Tech Spec 5.5 con `$wpdb->get_col()`, usando
     `$wpdb->prepare()` para el `meta_key`:
     ```sql
     SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
     JOIN {$wpdb->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = 'dlr_anio'
       AND p.post_type = 'vehiculo'
       AND p.post_status = 'publish'
     ORDER BY pm.meta_value+0 DESC
     ```
   - Devolver un array de enteros, sin transient (la caché de página de LiteSpeed
     cubre producción — Tech Spec 5.5).
   - Es la función única que usan el filtro y la validación del parámetro `anio`.

4. **`DLR_Catalogo_Query::marcas_disponibles(): array`**
   - Devolver solo los términos de la taxonomía `marca` que tengan al menos un
     vehículo **publicado** (`get_terms` con `hide_empty => true`).
   - Tech Spec 10.8: "Solo se listan marcas y años con vehículos publicados".

5. **`DLR_Catalogo_Query::sanear_filtros( array $entrada ): array`**
   - Normaliza y valida los parámetros según la tabla del Tech Spec 6.1:
     - `marca`: `sanitize_title()`; debe existir como término de la taxonomía `marca`
       (`term_exists`). **Si es inválido, se ignora** (se devuelve vacío), no se
       muestra error.
     - `anio`: `absint()`; debe estar en `anios_disponibles()`. Si no, se ignora.
     - `pagina`: `absint()`; rango 1 a `MAX_PAGINAS`. Si es inválido o 0, se usa `1`.
   - Devolver siempre un array con las tres claves.

6. **`DLR_Catalogo_Query::args( array $filtros, bool $acumulativo = true ): array`**
   - Construir los argumentos de `WP_Query`:
     - `post_type` = `vehiculo`
     - `post_status` = `publish` — **solo vehículos disponibles** (PRD 10)
     - `orderby` = `date`, `order` = `DESC` (Tech Spec 6.1)
     - `ignore_sticky_posts` = true
     - `no_found_rows` = **false** (se necesita el total para calcular `hay_mas`)
   - **Paginación acumulativa vs por bloque** (Tech Spec 6.1):
     - Si `$acumulativo` es `true` (portada): `posts_per_page` = `pagina * 12`,
       `paged` = 1. Así `?pagina=3` muestra los primeros 36 vehículos y el botón
       "atrás" del navegador devuelve la misma vista.
     - Si `$acumulativo` es `false` (endpoint REST): `posts_per_page` = 12,
       `paged` = `pagina`. Devuelve solo el bloque pedido.
   - Filtro por marca: `tax_query` con `taxonomy` = `marca`, `field` = `slug`.
   - Filtro por año: `meta_query` con `key` = `dlr_anio`, `compare` = `=`,
     `type` = `NUMERIC`.
   - **No agregar `meta_query` ni `tax_query` si el filtro está vacío**: una
     `meta_query` vacía degrada el rendimiento sin razón.

7. **`DLR_Catalogo_Query::hay_mas( int $pagina, int $total ): bool`**
   - `return ( $pagina * self::POR_PAGINA ) < $total;` (Tech Spec 6.2)

8. En `dlr-inventario.php`, agregar el `require_once`.

9. Verificar con WP-CLI contra los vehículos sembrados:
   ```
   docker compose run --rm wpcli eval 'print_r( DLR_Catalogo_Query::anios_disponibles() );'
   docker compose run --rm wpcli eval 'print_r( DLR_Catalogo_Query::sanear_filtros( array("marca"=>"bmw","anio"=>"2022","pagina"=>"3") ) );'
   docker compose run --rm wpcli eval 'print_r( DLR_Catalogo_Query::sanear_filtros( array("marca"=>"noexiste","anio"=>"1800","pagina"=>"999") ) );'
   docker compose run --rm wpcli eval '$q = new WP_Query( DLR_Catalogo_Query::args( array("marca"=>"","anio"=>0,"pagina"=>1) ) ); echo $q->found_posts;'
   ```
   Comprobar:
   - Los años salen ordenados de mayor a menor y sin repetidos.
   - Los filtros inválidos se ignoran; `pagina=999` se reduce a `1`.
   - Un vehículo en borrador **no** aparece en el conteo.
   - Con `acumulativo = true` y `pagina = 2`, `posts_per_page` es 24.

10. Correr `docker compose run --rm composer lint` — cero errores.

11. Commit:
    ```
    git commit -m "feat: agregar consulta única del catálogo con filtros y paginación"
    ```

## Cambios aplicados durante la ejecución (29-sep-2026)
- `anio` y `pagina` se convierten con `(int)` en lugar de `absint()`: `absint( -5 )`
  devuelve `5` (valor absoluto), así que `?pagina=-5` se convertía en la página 5. Ahora
  un negativo se ignora (`pagina` → 1, `anio` → 0).
- `sanear_filtros()` ignora valores que no sean escalares (`?marca[]=x`): con un array,
  `sanitize_title()` produce un error fatal en PHP 8.
- La consulta de años usa `$wpdb->prepare()` para `meta_key`, `post_type` y `post_status`.

## Criterio de aceptación
- Una sola clase define los args de `WP_Query` del catálogo.
- Los vehículos no publicados nunca aparecen.
- Los parámetros inválidos se ignoran silenciosamente.
- La paginación acumulativa devuelve `pagina * 12` posts.
- La clase no imprime HTML.
- PHPCS sin errores.
